<?php

namespace App\Repositories;

use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;

class DashboardRepository
{
    public function metrics(): array
    {
        $events = Event::where('status', 'published')->where('starts_at', '>=', now())->get(['id', 'capacity']);
        $active = Ticket::whereIn('event_id', $events->pluck('id'))->whereIn('status', ['reserved', 'checked_in'])->count();
        $checked = Ticket::whereIn('event_id', $events->pluck('id'))->where('status', 'checked_in')->count();
        $capacity = (int)$events->sum('capacity');
        return ['upcoming_events' => $events->count(), 'capacity' => $capacity, 'active_reservations' => $active, 'checked_in' => $checked,
            'occupancy_percent' => $capacity ? round($active * 100 / $capacity, 1) : 0,
            'pending_orders' => Order::where('status', 'requested')->count(),
            'most_viewed_products' => Product::where('is_active', true)->orderByDesc('views_count')->limit(5)->get(['id', 'name', 'views_count', 'stock_quantity']),
            'recent_tickets' => Ticket::with(['user:id,name', 'event:id,title', 'ticketType:id,name'])->latest('reserved_at')->limit(8)->get()];
    }
}
