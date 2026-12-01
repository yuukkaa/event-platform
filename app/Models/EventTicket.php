<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTicket extends Model
{
    protected $table = 'event_tickets';

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'name',
        'cost',
        'special_validity',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'ticket_id');
    }

    public function getValidityDescriptionAttribute(): ?string
    {
        if (!$this->special_validity) {
            return null;
        }

        $validity = json_decode($this->special_validity, true);

        if (($validity['type'] ?? null) === 'date' && !empty($validity['date'])) {
            return 'Available until ' . Carbon::parse($validity['date'])->format('F j, Y');
        }

        if (($validity['type'] ?? null) === 'amount' && isset($validity['amount'])) {
            return $validity['amount'] . ' tickets available';
        }

        return null;
    }
}