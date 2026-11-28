<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Resources\ProductResource;
use App\Repositories\ProductRepository;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function __construct(private ProductRepository $products, private ProductService $service) {}
    public function index() { $rows = $this->products->adminQuery()->paginate(20); return ApiResponse::success(['items' => ProductResource::collection($rows->items())->resolve(), 'pagination' => ['page' => $rows->currentPage(), 'pages' => $rows->lastPage(), 'total' => $rows->total()]]); }
    public function show(int $product) { return ApiResponse::success((new ProductResource($this->products->findAdmin($product)))->resolve()); }
    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('image')) $data['image_path'] = $request->file('image')->store('products', 'public');
        unset($data['image']);
        return ApiResponse::success((new ProductResource($this->service->create($data)))->resolve(), 'Producto creado.', 201);
    }
    public function update(StoreProductRequest $request, int $product)
    {
        $model = $this->products->findAdmin($product);
        $data = $request->validated();
        if ($request->hasFile('image')) {
            if ($model->image_path) Storage::disk('public')->delete($model->image_path);
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);
        return ApiResponse::success((new ProductResource($this->service->update($model, $data)))->resolve(), 'Producto actualizado.');
    }
    public function destroy(int $product)
    {
        $model = $this->products->findAdmin($product);
        $this->service->delete($model);
        return response()->noContent();
    }
    public function storeVariant(Request $request, int $product)
    {
        $data = $request->validate(['sku' => ['required', 'string', 'max:100', 'unique:product_variants,sku'], 'option_name' => ['required', 'string', 'max:60'], 'option_value' => ['required', 'string', 'max:80'], 'price' => ['nullable', 'numeric', 'min:0'], 'stock_quantity' => ['required', 'integer', 'min:0'], 'is_active' => ['sometimes', 'boolean']]);
        $model = $this->products->findAdmin($product);
        $variant = $this->service->createVariant($model, $data);
        return ApiResponse::success($variant, 'Variante creada.', 201);
    }
}
