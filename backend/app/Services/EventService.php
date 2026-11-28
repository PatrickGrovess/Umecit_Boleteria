<?php

namespace App\Services;

use App\Models\Event;
use App\Repositories\EventRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EventService
{
    public function __construct(private EventRepository $events, private TicketRepository $tickets, private TicketTypeRepository $types) {}

    public function create(array $data, int $adminId): Event
    {
        return DB::transaction(function () use ($data, $adminId) {
            $types = $data['ticket_types'] ?? [];
            unset($data['ticket_types']);
            if ($types && array_sum(array_map(fn ($type) => (int)$type['capacity'], $types)) > (int)$data['capacity']) throw new ConflictHttpException('La suma de cupos por categoría no puede superar el aforo global.');
            $data['created_by'] = $adminId;
            $data['slug'] = $data['slug'] ?? Str::slug($data['title']).'-'.Str::lower(Str::random(5));
            $event = $this->events->create($data);
            foreach ($types ?: [['name' => 'General', 'price' => $data['ticket_price'] ?? 0, 'capacity' => $data['capacity']]] as $type) $this->types->createForEvent($event->id, $type);
            return $this->events->withTicketTypes($event);
        });
    }

    public function update(Event $event, array $data): Event
    {
        return DB::transaction(function () use ($event, $data) {
            $locked = $this->events->lock($event->id);
            $types = $data['ticket_types'] ?? null;
            $requestedStatus = $data['status'] ?? null;
            unset($data['ticket_types']);
            unset($data['status']);
            $active = $this->tickets->activeCount($locked->id);
            $capacity = (int)($data['capacity'] ?? $locked->capacity);
            if ($capacity < $active) throw new ConflictHttpException('La capacidad no puede ser menor que las reservas vigentes.');
            $existingTypes = $this->types->forEvent($locked->id);
            $desiredNames = collect($types ?? [])->pluck('name')->filter()->all();
            if ($types !== null) {
                foreach ($existingTypes as $existing) {
                    if (in_array($existing->name, $desiredNames, true)) continue;
                    if ($this->types->activeTickets($existing->id) > 0) throw new ConflictHttpException("No se puede retirar {$existing->name}: tiene reservas vigentes.");
                    if ($this->types->hasTickets($existing->id)) $this->types->deactivate($existing);
                    else $this->types->delete($existing);
                }
                foreach ($types as $type) {
                    $existing = $existingTypes->firstWhere('name', $type['name']);
                    if ($existing) {
                        $used = $this->types->activeTickets($existing->id);
                        if ((int)$type['capacity'] < $used) throw new ConflictHttpException("La capacidad de {$existing->name} no puede quedar por debajo de sus reservas vigentes.");
                        $this->types->update($existing, $type);
                    } else $this->types->createForEvent($locked->id, $type);
                }
            }
            $allocated = $this->types->allocated($locked->id);
            if ($allocated < $active || $allocated > $capacity) throw new ConflictHttpException('La capacidad total de categorías debe cubrir las reservas y no superar el aforo global.');
            $this->events->update($locked, $data);
            if ($requestedStatus !== null) {
                if (!in_array($requestedStatus, ['draft', 'published', 'cancelled', 'completed'], true)) throw new \InvalidArgumentException('Estado no válido.');
                if ($requestedStatus === 'published' && !$this->events->hasActiveTicketTypes($locked)) throw new ConflictHttpException('Configura categorías válidas antes de publicar.');
                $this->events->setStatus($locked, $requestedStatus);
            }
            return $this->events->withTicketTypes($locked);
        });
    }

    public function delete(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $locked = $this->events->lock($event->id);
            if ($this->events->hasTickets($locked)) throw new ConflictHttpException('El evento tiene historial de entradas; cancélalo para conservar la trazabilidad.');
            $this->events->delete($locked);
        });
    }

    public function createTicketType(int $eventId, array $data): \App\Models\TicketType
    {
        return DB::transaction(function () use ($eventId, $data) {
            $event = $this->events->lock($eventId);
            if ($this->types->allocated($event->id) + (int)$data['capacity'] > $event->capacity) throw new ConflictHttpException('La capacidad de categorías superaría el aforo del evento.');
            return $this->types->createForEvent($event->id, $data);
        });
    }

    public function updateTicketType(int $id, array $data): \App\Models\TicketType
    {
        return DB::transaction(function () use ($id, $data) {
            $type = $this->types->lock($id);
            $event = $this->events->lock($type->event_id);
            $used = $this->types->activeTickets($type->id);
            $capacity = (int)($data['capacity'] ?? $type->capacity);
            if ($capacity < $used) throw new ConflictHttpException('La capacidad no puede quedar por debajo de las entradas activas.');
            if ($this->types->allocated($event->id, $type->id) + $capacity > $event->capacity) throw new ConflictHttpException('Las categorías superarían el aforo del evento.');
            return $this->types->update($type, $data);
        });
    }

    public function status(Event $event, string $status): Event
    {
        if (!in_array($status, ['draft', 'published', 'cancelled', 'completed'], true)) throw new \InvalidArgumentException('Estado no válido.');
        return DB::transaction(function () use ($event, $status) {
            $event = $this->events->lock($event->id);
            if ($status === 'published' && (!$this->events->hasActiveTicketTypes($event) || $this->types->allocated($event->id) > $event->capacity)) throw new ConflictHttpException('Configura categorías válidas antes de publicar.');
            return $this->events->setStatus($event, $status);
        });
    }

    public function availability(Event $event): array
    {
        $active = $this->tickets->activeCount($event->id);
        return ['capacity' => $event->capacity, 'reserved' => $active, 'available' => max(0, $event->capacity - $active)];
    }
}
