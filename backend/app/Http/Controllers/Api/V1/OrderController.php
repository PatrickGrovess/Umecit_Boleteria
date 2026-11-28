<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderRepository $orders, private OrderService $service) {}
    public function checkout(CheckoutRequest $request)
    {
        $result = $this->service->checkout($request->user(), $request->validated('tickets', []), $request->validated('products', []), $request->validated('idempotency_key'));
        return ApiResponse::privateSuccess(['order' => (new OrderResource($result['order']->load(['items', 'tickets.event', 'tickets.ticketType'])))->resolve(), 'replayed' => $result['replayed']], 'Solicitud registrada; no se procesó ningún pago.', $result['replayed'] ? 200 : 201);
    }
    public function createOrder(CreateOrderRequest $request)
    {
        $data = $request->validated();
        $result = $this->service->createSingleProduct($request->user(), $data['product_id'], $data['variant_id'] ?? null, $data['quantity'], $data['idempotency_key']);
        return ApiResponse::privateSuccess(['order' => (new OrderResource($result['order']->load(['items', 'tickets.event', 'tickets.ticketType'])))->resolve(), 'replayed' => $result['replayed']], 'Solicitud registrada; no se procesó ningún pago.', $result['replayed'] ? 200 : 201);
    }
    public function index(Request $request)
    {
        $orders = $this->orders->forUser($request->user()->id);
        return ApiResponse::privateSuccess(['items' => OrderResource::collection($orders->items())->resolve(), 'pagination' => ['page' => $orders->currentPage(), 'pages' => $orders->lastPage(), 'total' => $orders->total()]]);
    }
    public function show(Request $request, int $order) { return ApiResponse::privateSuccess((new OrderResource($this->orders->owned($request->user()->id, $order)))->resolve()); }
    public function cancel(Request $request, int $order)
    {
        $resource = new OrderResource($this->service->cancel($this->orders->owned($request->user()->id, $order)));
        return ApiResponse::privateSuccess($resource->resolve(), 'Solicitud cancelada.');
    }
}
