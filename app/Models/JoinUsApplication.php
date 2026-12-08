<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JoinUsApplication extends Model
{
    protected $fillable = [
        'type',
        'name',
        'email',
        'whatsapp',
        'organization',
        'event_id',
        'availability',
        'motivation',
        'status',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'volunteer' => 'Volunteer',
            'event' => 'Volunteer Event',
            'collaboration' => 'Kerja Sama Kolaborasi',
            default => 'Lainnya',
        };
    }
}
