<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'order_number' => $this->order_number, 'status' => $this->status, 'payment_status' => $this->payment_status,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => ['type' => $i->item_type, 'name' => $i->item_name_snapshot, 'variant' => $i->variant_snapshot, 'unit_price' => $i->unit_price_snapshot, 'quantity' => $i->quantity, 'total' => $i->total_snapshot])->values()),
            'tickets' => $this->whenLoaded('tickets', fn () => TicketResource::collection($this->tickets)),
            'created_at' => $this->created_at?->toISOString(), 'confirmed_at' => $this->confirmed_at?->toISOString(), 'delivered_at' => $this->delivered_at?->toISOString()];
    }
}
