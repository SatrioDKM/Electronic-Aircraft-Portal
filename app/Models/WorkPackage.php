<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'wp_number',
        'title',
        'planned_start',
        'planned_end',
        'status',
        'created_by',
    ];

    protected $appends = [
        'progress_percentage',
    ];

    protected function casts(): array
    {
        return [
            'planned_start' => 'date',
            'planned_end' => 'date',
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

    public function jobCards(): HasMany
    {
        return $this->hasMany(JobCard::class);
    }

    public function getProgressPercentageAttribute(): float
    {
        if ($this->relationLoaded('jobCards')) {
            $total = $this->jobCards->count();
            if ($total === 0) {
                return 0.0;
            }
            $completedOrInspected = $this->jobCards
                ->whereIn('status', ['Completed', 'Inspected'])
                ->count();

            return round(($completedOrInspected / $total) * 100, 1);
        }

        $total = $this->jobCards()->count();
        if ($total === 0) {
            return 0.0;
        }

        $completedOrInspected = $this->jobCards()
            ->whereIn('status', ['Completed', 'Inspected'])
            ->count();

        return round(($completedOrInspected / $total) * 100, 1);
    }
}
