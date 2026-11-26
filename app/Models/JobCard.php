<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_package_id',
        'ata_chapter_id',
        'jc_number',
        'task_title',
        'status',
        'completed_by',
        'inspected_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function workPackage(): BelongsTo
    {
        return $this->belongsTo(WorkPackage::class);
    }

    public function ataChapter(): BelongsTo
    {
        return $this->belongsTo(AtaChapter::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function technicalDocuments(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class);
    }

    public function technicalDocument()
    {
        return $this->hasOne(TechnicalDocument::class)->latestOfMany();
    }
}
