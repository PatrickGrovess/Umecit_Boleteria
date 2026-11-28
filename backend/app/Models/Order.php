<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['order_number', 'user_id', 'status', 'payment_status', 'idempotency_key', 'confirmed_at', 'confirmed_by', 'delivered_at', 'cancelled_at', 'paid_at', 'paid_marked_by'];
    protected function casts(): array { return ['confirmed_at' => 'datetime', 'delivered_at' => 'datetime', 'cancelled_at' => 'datetime', 'paid_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function tickets(): HasMany { return $this->hasMany(Ticket::class); }
}
