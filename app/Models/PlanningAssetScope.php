<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningAssetScope extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'scope_type',
        'name',
        'serial_number',
        'sort_order',
    ];

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function scopeLabel(): string
    {
        return match ($this->scope_type) {
            'aircraft' => 'Pesawat',
            'engine' => 'Engine',
            'apu' => 'APU',
            'landing_gear' => 'Landing Gear',
            default => ucfirst($this->scope_type),
        };
    }
}
