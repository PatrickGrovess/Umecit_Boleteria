<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class TicketService
{
    public function __construct(private EventRepository $events, private TicketRepository $tickets, private OrderRepository $orders, private TicketTypeRepository $types) {}

    public function reserve(User $user, int $eventId, array $items, string $idempotencyKey): array
    {
        $existing = $this->orders->findByIdempotency($user->id, $idempotencyKey);
        if ($existing) return ['order' => $existing, 'tickets' => $this->orders->ticketsForOrder($existing), 'replayed' => true];

        return DB::transaction(function () use ($user, $eventId, $items, $idempotencyKey) {
            $order = $this->orders->create(['order_number' => $this->orderNumber(), 'user_id' => $user->id, 'idempotency_key' => $idempotencyKey, 'status' => 'requested', 'payment_status' => 'unpaid']);
            $tickets = $this->reserveIntoOrder($user, $items, $order, $eventId);
            if ($tickets && collect($tickets)->every(fn ($ticket) => $ticket->payment_status === 'not_required')) $this->orders->updateTicketOrderStatus($order, 'not_required');
            return ['order' => $this->orders->withItems($order), 'tickets' => $tickets, 'replayed' => false];
        });
    }

    public function reserveIntoOrder(User $user, array $items, Order $order, ?int $requiredEventId = null): array
    {
        $requested = [];
        foreach ($items as $item) {
            $typeId = (int)$item['ticket_type_id'];
            $requested[$typeId] = ($requested[$typeId] ?? 0) + (int)$item['quantity'];
        }
        if (!$requested) return [];

        $types = $this->types->lockMany(array_keys($requested));
        if ($types->count() !== count($requested)) throw new UnprocessableEntityHttpException('Uno o más tipos de entrada ya no existen.');
        $eventIds = $types->pluck('event_id')->unique()->sort()->values();
        if ($requiredEventId && ($eventIds->count() !== 1 || (int)$eventIds->first() !== $requiredEventId)) throw new UnprocessableEntityHttpException('El tipo de entrada no pertenece al evento indicado.');

        $events = collect();
        foreach ($eventIds as $eventId) $events->put($eventId, $this->events->lock((int)$eventId));

        foreach ($events as $event) {
            if ($event->status !== 'published' || $event->starts_at->isPast() || ($event->booking_closes_at && $event->booking_closes_at->isPast())) {
                throw new ConflictHttpException('Este evento ya no acepta reservas.');
            }
            $eventRequested = 0;
            foreach ($requested as $typeId => $quantity) {
                $type = $types[$typeId];
                if ((int)$type->event_id !== (int)$event->id) continue;
                if (!$type->is_active) throw new ConflictHttpException('Una categoría seleccionada ya no está disponible.');
                $used = $this->tickets->activeCount($event->id, $type->id);
                if ($used + $quantity > $type->capacity) throw new ConflictHttpException("No hay suficientes cupos en {$type->name}.");
                $eventRequested += $quantity;
            }
            if ($this->tickets->activeCount($event->id) + $eventRequested > $event->capacity) throw new ConflictHttpException('No hay cupos suficientes para completar la reserva.');
        }

        $created = [];
        foreach ($requested as $typeId => $quantity) {
            /** @var \App\Models\TicketType $type */
            $type = $types[$typeId];
            $event = $events[$type->event_id];
            $group = (string) Str::uuid();
            for ($i = 0; $i < $quantity; $i++) {
                $secret = bin2hex(random_bytes(32));
                $created[] = $this->tickets->createWithRelations([
                    'uuid' => (string) Str::uuid(), 'booking_group' => $group, 'order_id' => $order->id,
                    'event_id' => $event->id, 'ticket_type_id' => $type->id, 'user_id' => $user->id,
                    'status' => 'reserved', 'payment_status' => (float)$type->price <= 0 ? 'not_required' : 'pending_manual',
                    'qr_secret_hash' => hash('sha256', $secret), 'qr_secret_encrypted' => Crypt::encryptString($secret),
                    'reserved_at' => now('UTC'),
                ]);
            }
            $this->orders->addTicketItem($order, [
                'item_type' => 'ticket', 'ticket_type_id' => $type->id, 'event_id' => $event->id,
                'item_name_snapshot' => $event->title, 'variant_snapshot' => $type->name,
                'unit_price_snapshot' => $type->price, 'quantity' => $quantity,
                'total_snapshot' => bcmul((string)$type->price, (string)$quantity, 2),
            ]);
        }
        return $created;
    }

    public function checkIn(string $payload, int $adminId): Ticket
    {
        if (!preg_match('/^UMECITEXP:1:([0-9a-fA-F-]{36}):([a-f0-9]{64})$/', $payload, $match)) throw new UnprocessableEntityHttpException('El contenido del QR no tiene un formato válido.');
        return DB::transaction(function () use ($match, $adminId) {
            $ticket = $this->tickets->lockUuid($match[1]);
            if (!hash_equals($ticket->qr_secret_hash, hash('sha256', $match[2]))) throw new UnprocessableEntityHttpException('El código QR no es válido.');
            if ($ticket->status === 'checked_in') throw new ConflictHttpException('Esta entrada ya fue utilizada.');
            if ($ticket->status !== 'reserved') throw new ConflictHttpException('Esta entrada no está activa.');
            if ($ticket->payment_status === 'pending_manual') throw new ConflictHttpException('El pago manual de esta entrada aún no está confirmado.');
            if ($ticket->event->status === 'cancelled') throw new ConflictHttpException('El evento fue cancelado.');
            return $this->tickets->update($ticket, ['status' => 'checked_in', 'checked_in_at' => now('UTC'), 'checked_in_by' => $adminId], ['event', 'ticketType', 'user']);
        });
    }

    public function markPaid(Ticket $ticket, int $adminId): Ticket
    {
        return DB::transaction(function () use ($ticket, $adminId) {
            $locked = $this->tickets->lockUuid($ticket->uuid);
            if ($locked->status !== 'reserved' || $locked->payment_status !== 'pending_manual') throw new ConflictHttpException('Esta entrada no requiere confirmación manual de pago.');
            $locked = $this->tickets->update($locked, ['payment_status' => 'paid_manual', 'paid_at' => now('UTC'), 'paid_marked_by' => $adminId]);
            if ($locked->order_id) {
                $order = $this->orders->lock($locked->order_id);
                if (!$this->orders->hasMerchandise($order) && !$this->orders->hasPendingTickets($order)) $this->orders->setPaidManually($order, $adminId);
            }
            return $this->tickets->findUuidWithRelations($locked->uuid, ['event', 'ticketType']);
        }, 3);
    }

    public function cancel(Ticket $ticket): Ticket
    {
        return DB::transaction(function () use ($ticket) {
            $locked = $this->tickets->lockUuid($ticket->uuid);
            if ($locked->status === 'checked_in') throw new ConflictHttpException('Una entrada ya utilizada no se puede cancelar.');
            if ($locked->payment_status === 'paid_manual') throw new ConflictHttpException('Una entrada pagada requiere revisión administrativa manual.');
            if ($locked->status === 'cancelled') return $locked;
            return $this->tickets->update($locked, ['status' => 'cancelled', 'cancelled_at' => now('UTC')], ['event', 'ticketType']);
        }, 3);
    }

    private function orderNumber(): string { return 'UMF-'.now('UTC')->format('ymd').'-'.Str::upper(Str::random(6)); }
}
