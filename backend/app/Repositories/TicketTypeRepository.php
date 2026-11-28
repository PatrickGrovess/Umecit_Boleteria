<?php

namespace App\Repositories;

use App\Models\TicketType;

class TicketTypeRepository
{
    public function list() { return TicketType::with('event')->orderBy('event_id')->orderBy('id')->get(); }
    public function lock(int $id): TicketType { return TicketType::query()->lockForUpdate()->findOrFail($id); }
    public function createForEvent(int $eventId, array $data): TicketType { return TicketType::create([...$data, 'event_id' => $eventId]); }
    public function update(TicketType $type, array $data): TicketType { $type->update($data); return $type->refresh(); }
    public function allocated(int $eventId, ?int $except = null): int { return (int)TicketType::where('event_id', $eventId)->where('is_active', true)->when($except, fn ($q) => $q->where('id', '<>', $except))->sum('capacity'); }
    public function forEvent(int $eventId) { return TicketType::query()->where('event_id', $eventId)->orderBy('id')->lockForUpdate()->get(); }
    public function find(int $id): TicketType { return TicketType::with('event')->findOrFail($id); }
    public function lockMany(array $ids) { return TicketType::query()->whereIn('id', $ids)->orderBy('event_id')->orderBy('id')->lockForUpdate()->get()->keyBy('id'); }
    public function activeTickets(int $id): int { return (int)TicketType::findOrFail($id)->tickets()->whereIn('status', ['reserved', 'checked_in'])->count(); }
    public function hasTickets(int $id): bool { return TicketType::findOrFail($id)->tickets()->exists(); }
    public function deactivate(TicketType $type): void { $type->update(['is_active' => false]); }
    public function delete(TicketType $type): void { $type->delete(); }
}
