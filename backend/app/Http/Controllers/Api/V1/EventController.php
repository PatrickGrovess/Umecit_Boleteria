<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Repositories\EventRepository;
use App\Services\EventService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(private EventRepository $events, private EventService $service) {}
    public function index(Request $request)
    {
        $events = $this->events->publicQuery($request->only('category', 'search', 'from'))->paginate(12)->withQueryString();
        return ApiResponse::success(['items' => EventResource::collection($events->items())->resolve(), 'pagination' => ['page' => $events->currentPage(), 'pages' => $events->lastPage(), 'total' => $events->total()]]);
    }
    public function show(string $slug) { return ApiResponse::success((new EventResource($this->events->findBySlug($slug)))->resolve()); }
    public function ticketTypes(int $id)
    {
        $event = $this->events->findAdmin($id);
        abort_unless($event->status === 'published', 404);
        return ApiResponse::success((new EventResource($event->load('ticketTypes')))->resolve());
    }
}
