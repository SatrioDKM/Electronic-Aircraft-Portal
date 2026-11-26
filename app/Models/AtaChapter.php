<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtaChapter extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'chapter_code',
        'title',
        'description',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(AtaChapter::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(AtaChapter::class, 'parent_id')->orderBy('chapter_code');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class);
    }

    public function jobCards(): HasMany
    {
        return $this->hasMany(JobCard::class);
    }

    public function technicalDocuments(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class);
    }
}
