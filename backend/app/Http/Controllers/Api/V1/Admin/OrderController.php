<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderRepository $orders, private OrderService $service) {}
    public function index() { $rows = $this->orders->adminQuery()->paginate(25); return ApiResponse::success(['items' => OrderResource::collection($rows->items())->resolve(), 'pagination' => ['page' => $rows->currentPage(), 'pages' => $rows->lastPage(), 'total' => $rows->total()]]); }
    public function confirm(Request $request, int $order)
    {
        $resource = new OrderResource($this->service->confirm($this->orders->findAdmin($order), $request->user()->id));
        return ApiResponse::success($resource->resolve(), 'Solicitud confirmada.');
    }
    public function deliver(int $order)
    {
        $resource = new OrderResource($this->service->deliver($this->orders->findAdmin($order)));
        return ApiResponse::success($resource->resolve(), 'Entrega registrada.');
    }
    public function cancel(int $order)
    {
        $resource = new OrderResource($this->service->cancel($this->orders->findAdmin($order)));
        return ApiResponse::success($resource->resolve(), 'Solicitud cancelada.');
    }
    public function markPaid(Request $request, int $order)
    {
        $resource = new OrderResource($this->service->markPaid($this->orders->findAdmin($order), $request->user()->id));
        return ApiResponse::success($resource->resolve(), 'Pago manual registrado.');
    }
}
