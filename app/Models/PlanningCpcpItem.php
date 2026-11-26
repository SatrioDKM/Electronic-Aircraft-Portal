<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningCpcpItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'planning_asset_scope_id',
        'mfg_reference',
        'description',
        'task_man_hours',
        'interval_repeat',
        'last_done_date',
        'last_done_hours',
        'last_done_cycles',
        'next_due_date',
        'next_due_hours',
        'next_due_cycles',
        'remaining_hours',
        'remaining_cycles',
        'remaining_days',
        'remaining_summary',
        'forecast_date',
        'forecast_note',
        'is_cpcp',
        'status',
        'evidence_path',
        'evidence_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'last_done_date' => 'date',
            'next_due_date' => 'date',
            'forecast_date' => 'date',
            'is_cpcp' => 'boolean',
            'last_done_hours' => 'decimal:2',
            'next_due_hours' => 'decimal:2',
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

    public function recalculateRemaining(float $aircraftFh, int $aircraftFc): void
    {
        $parts = [];

        if ($this->next_due_hours !== null) {
            $this->remaining_hours = max(0, round((float) $this->next_due_hours - $aircraftFh, 2));
            $parts[] = number_format((float) $this->remaining_hours, 1) . ' FH';
        }

        if ($this->next_due_cycles !== null) {
            $this->remaining_cycles = max(0, (int) $this->next_due_cycles - $aircraftFc);
            $parts[] = number_format((int) $this->remaining_cycles) . ' FC';
        }

        if ($this->next_due_date !== null) {
            $days = now()->startOfDay()->diffInDays($this->next_due_date->startOfDay(), false);
            $this->remaining_days = max(0, (int) $days);
            $parts[] = $this->remaining_days . ' Days';
        }

        if (!empty($parts)) {
            $this->remaining_summary = implode(' / ', $parts);
        }
    }
}
