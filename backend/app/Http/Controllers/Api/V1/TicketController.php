<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReserveTicketsRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Repositories\TicketRepository;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private TicketRepository $tickets, private TicketService $service) {}
    public function reserve(ReserveTicketsRequest $request, int $event)
    {
        $result = $this->service->reserve($request->user(), $event, $request->validated('items'), $request->validated('idempotency_key'));
        $data = ['order_number' => $result['order']->order_number, 'replayed' => $result['replayed'], 'tickets' => TicketResource::collection(collect($result['tickets']))->resolve()];
        return ApiResponse::privateSuccess($data, 'Reserva registrada.', $result['replayed'] ? 200 : 201);
    }
    public function index(Request $request)
    {
        $paginator = $this->tickets->forUser($request->user()->id);
        return ApiResponse::privateSuccess(['items' => TicketResource::collection($paginator->items())->resolve(), 'pagination' => ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage(), 'total' => $paginator->total()]]);
    }
    public function show(Request $request, string $uuid)
    {
        $ticket = $this->tickets->owned($request->user()->id, $uuid);
        return ApiResponse::privateSuccess((new TicketResource($ticket))->resolve());
    }
    public function cancel(Request $request, string $uuid)
    {
        $ticket = $this->tickets->owned($request->user()->id, $uuid);
        return ApiResponse::privateSuccess((new TicketResource($this->service->cancel($ticket)))->resolve(), 'Entrada cancelada.');
    }
    public function download(Request $request, string $uuid)
    {
        $ticket = $this->tickets->owned($request->user()->id, $uuid);
        abort_unless($ticket->qr_payload, 409, 'El QR estará disponible cuando la entrada esté habilitada.');
        $svg = (new Builder(writer: new SvgWriter(), data: $ticket->qr_payload, size: 260, margin: 8))->build()->getString();
        $pdf = Pdf::loadView('pdf.ticket', ['ticket' => $ticket->load(['event', 'ticketType', 'user']), 'qrSvg' => $svg])->setPaper('a4', 'landscape');
        $response = $pdf->download('umecit-experience-'.$ticket->uuid.'.pdf');
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }
}
