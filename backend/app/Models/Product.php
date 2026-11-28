<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use SoftDeletes;
    protected $fillable = ['name', 'slug', 'sku', 'description', 'category', 'price', 'stock_quantity', 'image_path', 'is_active', 'views_count'];
    protected function casts(): array { return ['price' => 'decimal:2', 'stock_quantity' => 'integer', 'views_count' => 'integer', 'is_active' => 'boolean']; }
    public function variants(): HasMany { return $this->hasMany(ProductVariant::class); }
}
