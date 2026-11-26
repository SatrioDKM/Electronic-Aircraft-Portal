<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicalDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'doc_number',
        'category',
        'ata_chapter_id',
        'aircraft_document_folder_id',
        'aircraft_id',
        'part_id',
        'job_card_id',
        'compliance_status',
        'file_path',
        'file_name',
        'version',
        'expiry_date',
        'uploaded_by',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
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

    public function aircraftDocumentFolder(): BelongsTo
    {
        return $this->belongsTo(AircraftDocumentFolder::class, 'aircraft_document_folder_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
