<?php

namespace App\Repositories;

use App\Models\Order;

class OrderRepository
{
    public function findByIdempotency(int $userId, string $key): ?Order { return Order::with('items')->where('user_id', $userId)->where('idempotency_key', $key)->first(); }
    public function lock(int $id): Order { return Order::query()->lockForUpdate()->findOrFail($id); }
    public function owned(int $userId, int $id): Order { return Order::with(['items.productVariant.product', 'items.ticketType', 'items.event', 'tickets.event', 'tickets.ticketType'])->where('user_id', $userId)->findOrFail($id); }
    public function findAdmin(int $id): Order { return Order::with(['items.productVariant.product', 'items.ticketType', 'tickets.event', 'tickets.ticketType'])->findOrFail($id); }
    public function forUser(int $userId) { return Order::with('items')->where('user_id', $userId)->latest()->paginate(20); }
    public function adminQuery() { return Order::with(['items.productVariant.product', 'items.ticketType', 'tickets.event', 'tickets.ticketType', 'user'])->latest(); }
    public function create(array $data): Order { return Order::create($data); }
    public function addItem(Order $order, array $data): void { $order->items()->create($data); }
    public function merchandiseLines(Order $order) { return $order->items()->where('item_type', 'product')->orderBy('product_variant_id')->get(); }
    public function addTicketItem(Order $order, array $data): void { $order->items()->create($data); }
    public function hasMerchandise(Order $order): bool { return $order->items()->where('item_type', 'product')->exists(); }
    public function hasPendingTickets(Order $order): bool { return $order->tickets()->where('status', 'reserved')->where('payment_status', 'pending_manual')->exists(); }
    public function setPaidManually(Order $order, int $adminId): void { $order->update(['payment_status' => 'paid_manual', 'paid_at' => now('UTC'), 'paid_marked_by' => $adminId]); }
    public function markPendingTicketsPaid(Order $order, int $adminId): void { $order->tickets()->where('payment_status', 'pending_manual')->where('status', 'reserved')->update(['payment_status' => 'paid_manual', 'paid_at' => now('UTC'), 'paid_marked_by' => $adminId]); }
    public function setPaymentStatus(Order $order, string $status): void { $order->update(['payment_status' => $status]); }
    public function setStatus(Order $order, array $data, array $relations = []): Order { $order->update($data); return $order->fresh($relations); }
    public function hasCheckedInTickets(Order $order): bool { return $order->tickets()->where('status', 'checked_in')->exists(); }
    public function cancelReservedTickets(Order $order): void { $order->tickets()->where('status', 'reserved')->update(['status' => 'cancelled', 'cancelled_at' => now('UTC')]); }
    public function ticketsForOrder(Order $order) { return $order->tickets()->with(['event', 'ticketType'])->get(); }
    public function withItems(Order $order): Order { return $order->load('items'); }
    public function updateTicketOrderStatus(Order $order, string $status): void { $order->update(['payment_status' => $status]); }
    public function withOrderDetails(Order $order): Order { return $order->fresh(['items', 'tickets']); }
}
