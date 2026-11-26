<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningPartTimeComponent extends Model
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
        'spec_limit_fh',
        'spec_limit_fc',
        'spec_limit_days',
        'spec_limit_label',
        'tracking_basis',
        'installed_date',
        'last_work_done_date',
        'asset_tsn',
        'asset_csn',
        'running_hours',
        'running_cycles',
        'running_days',
        'tso_hours',
        'cso_cycles',
        'remaining_hours',
        'remaining_cycles',
        'remaining_days',
        'expired_date',
        'forecast_date',
        'overhaul_count',
        'last_overhaul_date',
        'overhaul_history',
        'evidence_path',
        'evidence_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'installed_date' => 'date',
            'last_work_done_date' => 'date',
            'expired_date' => 'date',
            'forecast_date' => 'date',
            'last_overhaul_date' => 'date',
            'overhaul_history' => 'array',
            'spec_limit_fh' => 'decimal:2',
            'asset_tsn' => 'decimal:2',
            'running_hours' => 'decimal:2',
            'tso_hours' => 'decimal:2',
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
        $usesOverhaul = str_contains(strtoupper((string) $this->tracking_basis), 'TSO')
            || str_contains(strtoupper((string) $this->tracking_basis), 'CSO');

        if ($this->spec_limit_fh !== null) {
            $usedFh = $usesOverhaul ? (float) $this->tso_hours : (float) $this->running_hours;
            $this->remaining_hours = max(0, round((float) $this->spec_limit_fh - $usedFh, 2));
        }

        if ($this->spec_limit_fc !== null) {
            $usedFc = $usesOverhaul ? (int) $this->cso_cycles : (int) $this->running_cycles;
            $this->remaining_cycles = max(0, (int) $this->spec_limit_fc - $usedFc);
        }

        if ($this->spec_limit_days !== null) {
            $this->remaining_days = max(0, (int) $this->spec_limit_days - (int) $this->running_days);
        }
    }
}
