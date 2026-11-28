<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'sku', 'option_name', 'option_value', 'price', 'stock_quantity', 'is_active'];
    protected function casts(): array { return ['price' => 'decimal:2', 'stock_quantity' => 'integer', 'is_active' => 'boolean']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function orderItems(): HasMany { return $this->hasMany(OrderItem::class); }
}
