<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    protected $fillable = ['event_id', 'name', 'description', 'price', 'capacity', 'is_active'];
    protected function casts(): array { return ['price' => 'decimal:2', 'capacity' => 'integer', 'is_active' => 'boolean']; }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function tickets(): HasMany { return $this->hasMany(Ticket::class); }
}
