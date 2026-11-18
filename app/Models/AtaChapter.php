<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtaChapter extends Model
{
    use HasFactory;

    protected $fillable = [
        'chapter_code',
        'title',
    ];

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class);
    }

    public function jobCards(): HasMany
    {
        return $this->hasMany(JobCard::class);
    }
}
