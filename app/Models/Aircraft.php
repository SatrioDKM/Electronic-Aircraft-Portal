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

    public function documentFolders(): HasMany
    {
        return $this->hasMany(AircraftDocumentFolder::class);
    }

    public function deferredMaintenanceItems(): HasMany
    {
        return $this->hasMany(DeferredMaintenanceItem::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(AircraftAd::class);
    }

    public function sbs(): HasMany
    {
        return $this->hasMany(AircraftSb::class);
    }

    public function componentStatuses(): HasMany
    {
        return $this->hasMany(AircraftComponentStatus::class);
    }

    public function planningAssetScopes(): HasMany
    {
        return $this->hasMany(PlanningAssetScope::class)->orderBy('sort_order');
    }

    public function planningAdSbs(): HasMany
    {
        return $this->hasMany(PlanningAdSb::class);
    }

    public function planningComponentLists(): HasMany
    {
        return $this->hasMany(PlanningComponentList::class);
    }

    public function planningComponentStatuses(): HasMany
    {
        return $this->hasMany(PlanningComponentStatus::class);
    }

    public function planningPartTimeComponents(): HasMany
    {
        return $this->hasMany(PlanningPartTimeComponent::class);
    }

    public function planningCpcpItems(): HasMany
    {
        return $this->hasMany(PlanningCpcpItem::class);
    }

    public function planningLlpComponents(): HasMany
    {
        return $this->hasMany(PlanningLlpComponent::class);
    }
}
