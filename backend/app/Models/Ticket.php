<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = ['uuid', 'booking_group', 'order_id', 'event_id', 'ticket_type_id', 'user_id', 'status', 'payment_status', 'qr_secret_hash', 'qr_secret_encrypted', 'reserved_at', 'checked_in_at', 'checked_in_by', 'paid_at', 'paid_marked_by', 'cancelled_at'];
    protected $hidden = ['qr_secret_hash', 'qr_secret_encrypted'];
    protected function casts(): array { return ['reserved_at' => 'datetime', 'checked_in_at' => 'datetime', 'paid_at' => 'datetime', 'cancelled_at' => 'datetime']; }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function ticketType(): BelongsTo { return $this->belongsTo(TicketType::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function validator(): BelongsTo { return $this->belongsTo(User::class, 'checked_in_by'); }
    public function getQrPayloadAttribute(): ?string
    {
        if ($this->status !== 'reserved' || !in_array($this->payment_status, ['not_required', 'paid_manual'], true)) return null;
        try { return 'UMECITEXP:1:'.$this->uuid.':'.\Illuminate\Support\Facades\Crypt::decryptString($this->qr_secret_encrypted); }
        catch (\Throwable) { return null; }
    }
}
