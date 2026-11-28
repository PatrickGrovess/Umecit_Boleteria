<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $active = $this->tickets()->whereIn('status', ['reserved', 'checked_in'])->count();
        return ['id' => $this->id, 'title' => $this->title, 'slug' => $this->slug, 'description' => $this->description, 'category' => $this->category,
            'location' => $this->location, 'starts_at' => $this->starts_at?->toISOString(), 'ends_at' => $this->ends_at?->toISOString(),
            'booking_closes_at' => $this->booking_closes_at?->toISOString(), 'capacity' => $this->capacity, 'available_capacity' => max(0, $this->capacity - $active),
            'status' => $this->status, 'image_url' => $this->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path) : null,
            'ticket_types' => $this->whenLoaded('ticketTypes', fn () => $this->ticketTypes->where('is_active', true)->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'description' => $t->description, 'price' => $t->price, 'capacity' => $t->capacity, 'available' => max(0, $t->capacity - $t->tickets()->whereIn('status', ['reserved', 'checked_in'])->count())])->values()),
            'created_at' => $this->created_at?->toISOString()];
    }
}
