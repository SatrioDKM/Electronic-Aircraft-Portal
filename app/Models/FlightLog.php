<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'flight_date',
        'log_number',
        'added_fh',
        'added_fc',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'added_fh' => 'decimal:2',
            'added_fc' => 'integer',
        ];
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
