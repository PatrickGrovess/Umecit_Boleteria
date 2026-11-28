<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'item_type', 'product_variant_id', 'ticket_type_id', 'event_id', 'item_name_snapshot', 'variant_snapshot', 'unit_price_snapshot', 'quantity', 'total_snapshot'];
    protected function casts(): array { return ['unit_price_snapshot' => 'decimal:2', 'total_snapshot' => 'decimal:2', 'quantity' => 'integer']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function productVariant(): BelongsTo { return $this->belongsTo(ProductVariant::class); }
    public function ticketType(): BelongsTo { return $this->belongsTo(TicketType::class); }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
}
