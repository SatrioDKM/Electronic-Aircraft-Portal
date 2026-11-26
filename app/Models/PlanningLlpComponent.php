<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningLlpComponent extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'planning_asset_scope_id',
        'ata',
        'part_no',
        'serial_no',
        'description',
        'position',
        'installed_date',
        'life_limit_hours',
        'life_limit_cycles',
        'life_limit_days',
        'life_limit_label',
        'current_tsn',
        'current_csn',
        'remaining_hours',
        'remaining_cycles',
        'remaining_days',
        'expired_date',
        'evidence_path',
        'evidence_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'installed_date' => 'date',
            'expired_date' => 'date',
            'life_limit_hours' => 'decimal:2',
            'current_tsn' => 'decimal:2',
            'remaining_hours' => 'decimal:2',
        ];
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function assetScope(): BelongsTo
    {
        return $this->belongsTo(PlanningAssetScope::class, 'planning_asset_scope_id');
    }

    public function isPdfEvidence(): bool
    {
        return $this->evidence_path && strtolower(pathinfo($this->evidence_path, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function recalculateRemaining(): void
    {
        if ($this->life_limit_hours !== null) {
            $this->remaining_hours = max(0, round((float) $this->life_limit_hours - (float) $this->current_tsn, 2));
        }

        if ($this->life_limit_cycles !== null) {
            $this->remaining_cycles = max(0, (int) $this->life_limit_cycles - (int) $this->current_csn);
        }

        if ($this->expired_date !== null) {
            $days = now()->startOfDay()->diffInDays($this->expired_date->startOfDay(), false);
            $this->remaining_days = max(0, (int) $days);
        }
    }

    public function isCritical(): bool
    {
        $critFh = $this->remaining_hours !== null && (float) $this->remaining_hours <= 100;
        $critFc = $this->remaining_cycles !== null && (int) $this->remaining_cycles <= 50;
        $critDays = $this->remaining_days !== null && (int) $this->remaining_days <= 30;

        return $critFh || $critFc || $critDays;
    }
}
