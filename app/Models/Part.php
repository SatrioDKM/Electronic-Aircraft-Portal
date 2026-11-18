<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'ata_chapter_id',
        'part_number',
        'serial_number',
        'name',
        'status',
        'tsn_fh',
        'csn_fc',
        'tso_fh',
        'cso_fc',
        'limit_fh',
        'limit_fc',
        'expiry_date',
    ];

    protected function casts(): array
    {
        return [
            'tsn_fh' => 'decimal:2',
            'csn_fc' => 'integer',
            'tso_fh' => 'decimal:2',
            'cso_fc' => 'integer',
            'limit_fh' => 'decimal:2',
            'limit_fc' => 'integer',
            'expiry_date' => 'date',
        ];
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function ataChapter(): BelongsTo
    {
        return $this->belongsTo(AtaChapter::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PartHistory::class);
    }

    public function technicalDocuments(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class);
    }
}
