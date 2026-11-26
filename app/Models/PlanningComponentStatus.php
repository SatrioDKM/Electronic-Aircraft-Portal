<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningComponentStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'planning_asset_scope_id',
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

    public function assetScope(): BelongsTo
    {
        return $this->belongsTo(PlanningAssetScope::class, 'planning_asset_scope_id');
    }

    public function isPdfEvidence(): bool
    {
        return $this->evidence_path && strtolower(pathinfo($this->evidence_path, PATHINFO_EXTENSION)) === 'pdf';
    }
}
