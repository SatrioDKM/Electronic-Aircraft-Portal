<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AircraftSb extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'ac_reg',
        'ata',
        'sb_no',
        'related_ad_no',
        'description',
        'embodied_doc',
        'remarks',
        'jobcard_id',
        'evidence_path',
        'evidence_name',
        'created_by',
        'updated_by',
    ];

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class, 'jobcard_id');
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
