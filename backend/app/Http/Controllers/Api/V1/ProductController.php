<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Repositories\ProductRepository;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductRepository $products, private ProductService $service) {}
    public function index(Request $request)
    {
        $paginator = $this->products->publicQuery($request->only('category', 'search', 'available'))->paginate(12)->withQueryString();
        return ApiResponse::success(['items' => ProductResource::collection($paginator->items())->resolve(), 'pagination' => ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage(), 'total' => $paginator->total()]]);
    }
    public function show(Request $request, string $slug)
    {
        $dedupe = 'product-view:'.hash('sha256', $request->session()->getId().':'.$slug);
        return ApiResponse::success((new ProductResource($this->service->show($slug, $dedupe)))->resolve());
    }
    public function variants(int $id)
    {
        $product = $this->products->findAdmin($id);
        abort_unless($product->is_active, 404);
        return ApiResponse::success($product->variants->where('is_active', true)->values()->map(fn ($v) => ['id' => $v->id, 'sku' => $v->sku, 'option_name' => $v->option_name, 'option_value' => $v->option_value, 'price' => $v->price ?? $product->price, 'stock_quantity' => $v->stock_quantity]));
    }
}
