<?php

namespace App\Repositories;

use App\Models\Event;

class EventRepository
{
    public function publicQuery(array $filters = [])
    {
        return Event::query()->where('status', 'published')->where('starts_at', '>=', now())
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(fn ($s) => $s->where('title', 'like', "%{$v}%")->orWhere('description', 'like', "%{$v}%")))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('starts_at', '>=', $v))
            ->orderBy('starts_at')->with('ticketTypes');
    }

    public function findBySlug(string $slug): Event { return Event::query()->where('status', 'published')->with('ticketTypes')->where('slug', $slug)->firstOrFail(); }
    public function findAdmin(int $id): Event { return Event::withTrashed()->with('ticketTypes')->findOrFail($id); }
    public function lock(int $id): Event { return Event::query()->lockForUpdate()->findOrFail($id); }
    public function create(array $data): Event { return Event::create($data); }
    public function update(Event $event, array $data): Event { $event->update($data); return $event->refresh(); }
    public function delete(Event $event): void { $event->delete(); }
    public function hasTickets(Event $event): bool { return $event->tickets()->exists(); }
    public function hasActiveTicketTypes(Event $event): bool { return $event->ticketTypes()->where('is_active', true)->exists(); }
    public function setStatus(Event $event, string $status): Event { $event->update(['status' => $status]); return $event->fresh()->load('ticketTypes'); }
    public function withTicketTypes(Event $event): Event { return $event->load('ticketTypes'); }
    public function adminQuery() { return Event::withTrashed()->with('ticketTypes')->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', ['reserved', 'checked_in'])])->orderByDesc('starts_at'); }
}
