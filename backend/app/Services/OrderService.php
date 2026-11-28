<?php

namespace App\Services;

use App\Models\User;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class OrderService
{
    public function __construct(private OrderRepository $orders, private ProductRepository $products, private TicketService $tickets) {}

    public function createSingleProduct(User $user, int $productId, ?int $variantId, int $quantity, string $idempotencyKey): array
    {
        $existing = $this->orders->findByIdempotency($user->id, $idempotencyKey);
        if ($existing) return ['order' => $existing, 'tickets' => $this->orders->ticketsForOrder($existing), 'replayed' => true];
        $variant = $this->products->activeVariantForProduct($productId, $variantId);
        return $this->checkout($user, [], [['variant_id' => $variant->id, 'quantity' => $quantity]], $idempotencyKey);
    }

    public function checkout(User $user, array $ticketItems, array $productItems, string $idempotencyKey): array
    {
        $existing = $this->orders->findByIdempotency($user->id, $idempotencyKey);
        if ($existing) return ['order' => $existing, 'tickets' => $this->orders->ticketsForOrder($existing), 'replayed' => true];
        if (!$ticketItems && !$productItems) throw new UnprocessableEntityHttpException('Agrega al menos una entrada o producto.');

        $result = DB::transaction(function () use ($user, $ticketItems, $productItems, $idempotencyKey) {
            $order = $this->orders->create(['order_number' => 'UMF-'.now('UTC')->format('ymd').'-'.Str::upper(Str::random(6)), 'user_id' => $user->id, 'idempotency_key' => $idempotencyKey]);
            $createdTickets = $this->tickets->reserveIntoOrder($user, $ticketItems, $order);
            foreach ($productItems as $item) {
                $variant = $this->products->findVariantForOrder((int)$item['variant_id']);
                if (!$variant->is_active || !$variant->product->is_active) throw new ConflictHttpException('Un producto del carrito ya no está disponible.');
                if ($variant->stock_quantity < (int)$item['quantity']) throw new ConflictHttpException('La disponibilidad de una variante cambió; actualiza el carrito.');
                $price = $variant->price ?? $variant->product->price;
                $total = bcmul((string)$price, (string)$item['quantity'], 2);
                $this->orders->addItem($order, ['item_type' => 'product', 'product_variant_id' => $variant->id,
                    'item_name_snapshot' => $variant->product->name, 'variant_snapshot' => $variant->option_name.': '.$variant->option_value,
                    'unit_price_snapshot' => $price, 'quantity' => $item['quantity'], 'total_snapshot' => $total]);
            }
            if (!$productItems && $createdTickets && collect($createdTickets)->every(fn ($ticket) => $ticket->payment_status === 'not_required')) $this->orders->setPaymentStatus($order, 'not_required');
            return ['order' => $this->orders->withItems($order), 'tickets' => $createdTickets, 'replayed' => false];
        }, 3);
        return $result;
    }

    public function confirm(Order $order, int $adminId): Order
    {
        return DB::transaction(function () use ($order, $adminId) {
            $order = $this->orders->lock($order->id);
            if ($order->status !== 'requested') throw new ConflictHttpException('Solo se pueden confirmar solicitudes nuevas.');
            $lines = $this->orders->merchandiseLines($order);
            if ($lines->isEmpty()) throw new ConflictHttpException('Esta solicitud no contiene productos para confirmar inventario.');
            if (!$this->products->deductLines($lines)) throw new ConflictHttpException('Inventario insuficiente para confirmar la solicitud.');
            return $this->orders->setStatus($order, ['status' => 'confirmed', 'confirmed_at' => now('UTC'), 'confirmed_by' => $adminId], ['items', 'user']);
        }, 3);
    }

    public function markPaid(Order $order, int $adminId): Order
    {
        if ($order->payment_status === 'not_required') throw new ConflictHttpException('Esta solicitud no requiere pago.');
        if (!in_array($order->status, ['requested', 'confirmed'], true)) throw new ConflictHttpException('El estado de esta solicitud no admite registrar el pago.');
        return DB::transaction(function () use ($order, $adminId) {
            $this->orders->setPaidManually($order, $adminId);
            $this->orders->markPendingTicketsPaid($order, $adminId);
            return $this->orders->withOrderDetails($order);
        });
    }

    public function deliver(Order $order): Order
    {
        if ($order->status !== 'confirmed') throw new ConflictHttpException('Confirma la solicitud antes de registrar la entrega.');
        if ($order->payment_status !== 'paid_manual') throw new ConflictHttpException('Registra el pago manual antes de cerrar la entrega.');
        return $this->orders->setStatus($order, ['status' => 'delivered', 'delivered_at' => now('UTC')], ['items']);
    }

    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = $this->orders->lock($order->id);
            if ($order->status === 'delivered') throw new ConflictHttpException('Una solicitud entregada no se puede cancelar.');
            if ($this->orders->hasCheckedInTickets($order)) throw new ConflictHttpException('Una solicitud con entradas ya utilizadas no se puede cancelar.');
            if ($order->payment_status === 'paid_manual') throw new ConflictHttpException('Una solicitud pagada requiere revisión administrativa manual.');
            if ($order->status === 'cancelled') return $order;
            if ($order->status === 'confirmed') {
                $this->products->restoreLines($this->orders->merchandiseLines($order));
            }
            $this->orders->cancelReservedTickets($order);
            return $this->orders->setStatus($order, ['status' => 'cancelled', 'cancelled_at' => now('UTC')], ['items']);
        }, 3);
    }
}
