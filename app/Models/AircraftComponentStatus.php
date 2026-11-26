<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AircraftComponentStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'ac_reg',
        'ata',
        'part_no',
        'description',
        'serial_no',
        'position',
        'date_installed',
        'evidence_path',
        'evidence_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_installed' => 'date',
        ];
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isPdfEvidence(): bool
    {
        if (!$this->evidence_path) {
            return false;
        }

        return strtolower(pathinfo($this->evidence_path, PATHINFO_EXTENSION)) === 'pdf';
    }
}
