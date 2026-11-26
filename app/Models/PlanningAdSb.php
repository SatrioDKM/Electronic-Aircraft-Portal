<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningAdSb extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'planning_asset_scope_id',
        'record_type',
        'ad_no',
        'sb_no',
        'related_ad_no',
        'asb_sb_ref',
        'ata',
        'daao',
        'effective_date',
        'description',
        'embodied_doc',
        'last_compliance_hrs',
        'last_compliance_cyc',
        'last_compliance_date',
        'repeat_interval',
        'next_due',
        'remaining',
        'status',
        'remarks',
        'jobcard_id',
        'evidence_path',
        'evidence_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'last_compliance_date' => 'date',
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

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class, 'jobcard_id');
    }

    public function isPdfEvidence(): bool
    {
        return $this->evidence_path && strtolower(pathinfo($this->evidence_path, PATHINFO_EXTENSION)) === 'pdf';
    }
}
