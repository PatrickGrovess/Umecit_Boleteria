<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'slug' => $this->slug, 'sku' => $this->sku, 'description' => $this->description,
            'category' => $this->category, 'price' => $this->price, 'stock_quantity' => $this->stock_quantity, 'is_active' => $this->is_active,
            'image_url' => $this->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path) : null,
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($v) => ['id' => $v->id, 'sku' => $v->sku, 'option_name' => $v->option_name, 'option_value' => $v->option_value, 'price' => $v->price ?? $this->price, 'stock_quantity' => $v->stock_quantity, 'is_active' => $v->is_active])->values()),
            'views_count' => $this->views_count];
    }
}
