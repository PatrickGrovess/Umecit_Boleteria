<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#10254d} .ticket{border:2px solid #10254d;padding:30px;display:flex;min-height:400px} .info{width:72%;padding-right:28px} .qr{width:28%;border-left:2px dashed #10254d;text-align:center;padding:20px} h1{font-size:30px;color:#10254d} .brand{background:#0b1e43;color:white;padding:12px;font-weight:bold;letter-spacing:2px} .muted{color:#62718d}.qr svg{width:190px;height:190px}
</style></head><body>
<div class="ticket"><section class="info"><div class="brand">UMECIT EXPERIENCE · BOLETO DIGITAL</div><h1>{{ $ticket->event->title }}</h1><p>{{ $ticket->event->starts_at->timezone('America/Panama')->format('l d/m/Y · g:i a') }} · {{ $ticket->event->location }}</p><hr><p><strong>Categoría:</strong> {{ $ticket->ticketType->name }}</p><p><strong>Asistente:</strong> {{ $ticket->user->name }}</p><p><strong>Identificador:</strong> {{ $ticket->uuid }}</p><p><strong>Estado:</strong> {{ $ticket->payment_status === 'pending_manual' ? 'Reserva registrada — Pendiente de pago' : 'Entrada habilitada' }}</p><p class="muted">Presenta el QR en el acceso. Cada entrada es válida para un solo ingreso.</p></section><section class="qr">{!! $qrSvg !!}<p>{{ $ticket->uuid }}</p></section></div>
</body></html>
