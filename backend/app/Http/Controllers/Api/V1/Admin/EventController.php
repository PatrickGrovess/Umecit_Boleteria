<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Resources\EventResource;
use App\Repositories\EventRepository;
use App\Services\EventService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    public function __construct(private EventRepository $events, private EventService $service, private \App\Repositories\TicketRepository $tickets) {}
    public function index() { $events = $this->events->adminQuery()->paginate(20); return ApiResponse::success(['items' => $events->items(), 'pagination' => ['page' => $events->currentPage(), 'pages' => $events->lastPage(), 'total' => $events->total()]]); }
    public function show(int $event) { return ApiResponse::success((new EventResource($this->events->findAdmin($event)))->resolve()); }
    public function store(StoreEventRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('image')) $data['image_path'] = $request->file('image')->store('events', 'public');
        unset($data['image']);
        return ApiResponse::success((new EventResource($this->service->create($data, $request->user()->id)))->resolve(), 'Evento creado.', 201);
    }
    public function update(StoreEventRequest $request, int $event)
    {
        $model = $this->events->findAdmin($event);
        $data = $request->validated();
        if ($request->hasFile('image')) {
            if ($model->image_path) Storage::disk('public')->delete($model->image_path);
            $data['image_path'] = $request->file('image')->store('events', 'public');
        }
        unset($data['image']);
        return ApiResponse::success((new EventResource($this->service->update($model, $data)))->resolve(), 'Evento actualizado.');
    }
    public function destroy(int $event)
    {
        $model = $this->events->findAdmin($event);
        $this->service->delete($model);
        return response()->noContent();
    }
    public function status(Request $request, int $event)
    {
        $data = $request->validate(['status' => ['required', 'in:draft,published,cancelled,completed']]);
        return ApiResponse::success((new EventResource($this->service->status($this->events->findAdmin($event), $data['status'])))->resolve(), 'Estado actualizado.');
    }
    public function attendees(int $event)
    {
        $this->events->findAdmin($event);
        $tickets = $this->tickets->attendees($event);
        return ApiResponse::success(['items' => $tickets->items(), 'pagination' => ['page' => $tickets->currentPage(), 'pages' => $tickets->lastPage(), 'total' => $tickets->total()]]);
    }
}
