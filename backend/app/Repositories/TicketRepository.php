<?php

namespace App\Repositories;

use App\Models\Ticket;

class TicketRepository
{
    public function activeCount(int $eventId, ?int $typeId = null): int
    {
        return Ticket::query()->where('event_id', $eventId)->whereIn('status', ['reserved', 'checked_in'])
            ->when($typeId, fn ($q) => $q->where('ticket_type_id', $typeId))->count();
    }

    public function lockUuid(string $uuid): Ticket { return Ticket::query()->with('event')->where('uuid', $uuid)->lockForUpdate()->firstOrFail(); }
    public function findUuid(string $uuid): Ticket { return Ticket::query()->where('uuid', $uuid)->firstOrFail(); }
    public function findUuidWithRelations(string $uuid, array $relations): Ticket { return Ticket::with($relations)->where('uuid', $uuid)->firstOrFail(); }
    public function create(array $data): Ticket { return Ticket::create($data); }
    public function createWithRelations(array $data): Ticket { return Ticket::create($data)->load(['event', 'ticketType']); }
    public function update(Ticket $ticket, array $data, array $relations = []): Ticket { $ticket->update($data); return $ticket->fresh($relations); }
    public function forUser(int $userId) { return Ticket::with(['event', 'ticketType'])->where('user_id', $userId)->latest('reserved_at')->paginate(20); }
    public function owned(int $userId, string $uuid): Ticket { return Ticket::with(['event', 'ticketType'])->where('user_id', $userId)->where('uuid', $uuid)->firstOrFail(); }
    public function adminQuery() { return Ticket::with(['event', 'ticketType', 'user'])->latest('reserved_at'); }
    public function attendees(int $eventId) { return Ticket::with(['user', 'ticketType'])->where('event_id', $eventId)->latest('reserved_at')->paginate(30); }
}
