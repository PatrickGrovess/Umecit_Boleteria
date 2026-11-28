<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\TicketTypeRepository;
use App\Services\EventService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class TicketTypeController extends Controller
{
    public function __construct(private TicketTypeRepository $types, private EventService $service) {}
    public function index() { return ApiResponse::success($this->types->list()); }
    public function store(Request $request, int $event)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string'], 'price' => ['required', 'numeric', 'min:0'], 'capacity' => ['required', 'integer', 'min:1'], 'is_active' => ['sometimes', 'boolean']]);
        return ApiResponse::success($this->service->createTicketType($event, $data), 'Categoría creada.', 201);
    }
    public function update(Request $request, int $ticketType)
    {
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:100'], 'description' => ['nullable', 'string'], 'price' => ['sometimes', 'numeric', 'min:0'], 'capacity' => ['sometimes', 'integer', 'min:1'], 'is_active' => ['sometimes', 'boolean']]);
        return ApiResponse::success($this->service->updateTicketType($ticketType, $data), 'Categoría actualizada.');
    }
}
