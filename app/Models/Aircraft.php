<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aircraft extends Model
{
    use HasFactory;

    protected $table = 'aircrafts';

    protected $fillable = [
        'aircraft_type_id',
        'registration_number',
        'msn',
        'total_fh',
        'total_fc',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_fh' => 'decimal:2',
            'total_fc' => 'integer',
        ];
    }

    public function aircraftType(): BelongsTo
    {
        return $this->belongsTo(AircraftType::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class);
    }

    public function flightLogs(): HasMany
    {
        return $this->hasMany(FlightLog::class);
    }

    public function partHistories(): HasMany
    {
        return $this->hasMany(PartHistory::class);
    }

    public function workPackages(): HasMany
    {
        return $this->hasMany(WorkPackage::class);
    }

    public function technicalDocuments(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class);
    }
}
