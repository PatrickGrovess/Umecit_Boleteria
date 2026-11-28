<?php

namespace App\Repositories;

use App\Models\Product;
use App\Models\ProductVariant;

class ProductRepository
{
    public function publicQuery(array $filters = [])
    {
        return Product::query()->where('is_active', true)->with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(fn ($s) => $s->where('name', 'like', "%{$v}%")->orWhere('description', 'like', "%{$v}%")))
            ->when(isset($filters['available']) && $filters['available'], fn ($q) => $q->where('stock_quantity', '>', 0))
            ->orderBy('name');
    }

    public function findBySlug(string $slug): Product { return Product::with(['variants' => fn ($q) => $q->where('is_active', true)])->where('is_active', true)->where('slug', $slug)->firstOrFail(); }
    public function findAdmin(int $id): Product { return Product::withTrashed()->with('variants')->findOrFail($id); }
    public function lockVariant(int $id): ProductVariant { return ProductVariant::query()->lockForUpdate()->findOrFail($id); }
    public function adminQuery() { return Product::withTrashed()->with('variants')->orderBy('name'); }
    public function create(array $data): Product { return Product::create($data); }
    public function update(Product $product, array $data): Product { $product->update($data); return $product; }
    public function updateVariantBySku(Product $product, array $data): void { $product->variants()->updateOrCreate(['sku' => $data['sku']], $data); }
    public function deactivateVariantsExcept(Product $product, array $skus): void { $product->variants()->whereNotIn('sku', $skus)->update(['is_active' => false]); }
    public function freshWithVariants(Product $product): Product { return $product->fresh('variants'); }
    public function findAdminVariant(int $id): ProductVariant { return ProductVariant::with('product')->findOrFail($id); }
    public function hasOrderHistory(Product $product): bool { return $product->variants()->whereHas('orderItems')->exists(); }
    public function createVariant(Product $product, array $data): ProductVariant { return $product->variants()->create($data); }
    public function syncStockTotal(Product $product): Product { $product->update(['stock_quantity' => (int)$product->variants()->sum('stock_quantity')]); return $product->fresh('variants'); }
    public function deactivate(Product $product): void { $product->update(['is_active' => false]); }
    public function delete(Product $product): void { $product->delete(); }
    public function incrementViews(int $productId): void { Product::whereKey($productId)->increment('views_count'); }
    public function activeVariantForProduct(int $productId, ?int $variantId = null): ProductVariant
    {
        return ProductVariant::query()->where('product_id', $productId)->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->when($variantId, fn ($query) => $query->whereKey($variantId))->firstOrFail();
    }
    public function findVariantForOrder(int $variantId): ProductVariant { return ProductVariant::with('product')->findOrFail($variantId); }
    public function deductLines($lines): bool
    {
        $variants = ProductVariant::query()->whereIn('id', collect($lines)->pluck('product_variant_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($lines as $line) if (!isset($variants[$line->product_variant_id]) || $variants[$line->product_variant_id]->stock_quantity < $line->quantity) return false;
        foreach ($lines as $line) $variants[$line->product_variant_id]->decrement('stock_quantity', $line->quantity);
        foreach ($variants->pluck('product_id')->unique() as $productId) Product::whereKey($productId)->update(['stock_quantity' => ProductVariant::where('product_id', $productId)->sum('stock_quantity')]);
        return true;
    }
    public function restoreLines($lines): void
    {
        $variants = ProductVariant::query()->whereIn('id', collect($lines)->pluck('product_variant_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($lines as $line) if (isset($variants[$line->product_variant_id])) $variants[$line->product_variant_id]->increment('stock_quantity', $line->quantity);
        foreach ($variants->pluck('product_id')->unique() as $productId) Product::whereKey($productId)->update(['stock_quantity' => ProductVariant::where('product_id', $productId)->sum('stock_quantity')]);
    }
}
