<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'part_id',
        'aircraft_id',
        'action',
        'fh_at_event',
        'fc_at_event',
        'remarks',
        'event_date',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'fh_at_event' => 'decimal:2',
            'fc_at_event' => 'integer',
            'event_date' => 'date',
        ];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
