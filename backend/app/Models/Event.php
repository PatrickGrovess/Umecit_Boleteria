<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'slug', 'description', 'category', 'location', 'starts_at', 'ends_at', 'booking_closes_at', 'capacity', 'ticket_price', 'status', 'image_path', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'booking_closes_at' => 'datetime', 'capacity' => 'integer', 'ticket_price' => 'decimal:2'];
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function ticketTypes(): HasMany { return $this->hasMany(TicketType::class); }
    public function tickets(): HasMany { return $this->hasMany(Ticket::class); }
    public function activeTickets(): HasMany { return $this->tickets()->whereIn('status', ['reserved', 'checked_in']); }
}
