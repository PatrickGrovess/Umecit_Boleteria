<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['uuid' => $this->uuid, 'booking_group' => $this->booking_group, 'status' => $this->status, 'payment_status' => $this->payment_status,
            'qr_payload' => $request->user()?->id === $this->user_id ? $this->qr_payload : null,
            'event' => $this->whenLoaded('event', fn () => ['title' => $this->event->title, 'slug' => $this->event->slug, 'starts_at' => $this->event->starts_at?->toISOString(), 'location' => $this->event->location]),
            'ticket_type' => $this->whenLoaded('ticketType', fn () => ['name' => $this->ticketType->name, 'price' => $this->ticketType->price]),
            'reserved_at' => $this->reserved_at?->toISOString(), 'checked_in_at' => $this->checked_in_at?->toISOString()];
    }
}
