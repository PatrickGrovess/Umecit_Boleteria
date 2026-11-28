<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Repositories\TicketRepository;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class TicketValidationController extends Controller
{
    public function __construct(private TicketRepository $tickets, private TicketService $service) {}
    public function checkIn(Request $request)
    {
        $data = $request->validate(['qr_payload' => ['required', 'string', 'max:500']]);
        return ApiResponse::success((new TicketResource($this->service->checkIn($data['qr_payload'], $request->user()->id)))->resolve(), 'Entrada validada.');
    }
    public function markPaid(Request $request, string $uuid)
    {
        $ticket = $this->tickets->findUuid($uuid);
        return ApiResponse::success((new TicketResource($this->service->markPaid($ticket, $request->user()->id)))->resolve(), 'Pago manual registrado.');
    }
}
