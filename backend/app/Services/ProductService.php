<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProductService
{
    public function __construct(private ProductRepository $products) {}

    public function show(string $slug, string $dedupeKey): Product
    {
        $product = $this->products->findBySlug($slug);
        if (!Cache::has($dedupeKey)) {
            $this->products->incrementViews($product->id);
            Cache::put($dedupeKey, true, now()->addMinutes(10));
            $product->views_count++;
        }
        return $product;
    }

    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $variants = $data['variants'] ?? [];
            unset($data['variants']);
            $data['slug'] = $data['slug'] ?? Str::slug($data['name']).'-'.Str::lower(Str::random(5));
            $data['stock_quantity'] = 0;
            $product = $this->products->create($data);
            foreach ($variants as $variant) $this->products->createVariant($product, $variant);
            return $this->products->syncStockTotal($product);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $variants = $data['variants'] ?? null;
            unset($data['variants'], $data['stock_quantity']);
            $this->products->update($product, $data);
            if ($variants !== null) {
                $keep = collect($variants)->pluck('sku')->all();
                $this->products->deactivateVariantsExcept($product, $keep);
                foreach ($variants as $variant) {
                    $this->products->updateVariantBySku($product, $variant);
                }
                $this->products->syncStockTotal($product);
            }
            return $this->products->freshWithVariants($product);
        });
    }

    public function createVariant(Product $product, array $data): \App\Models\ProductVariant
    {
        return DB::transaction(function () use ($product, $data) {
            $variant = $this->products->createVariant($product, $data);
            $this->products->syncStockTotal($product);
            return $variant;
        });
    }

    public function delete(Product $product): void
    {
        if ($this->products->hasOrderHistory($product)) throw new ConflictHttpException('El producto tiene órdenes históricas y debe permanecer disponible para auditoría.');
        DB::transaction(function () use ($product) {
            $this->products->deactivate($product);
            $this->products->delete($product);
        });
    }
}
