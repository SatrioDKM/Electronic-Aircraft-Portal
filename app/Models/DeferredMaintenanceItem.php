<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeferredMaintenanceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'ac_reg',
        'aml_open_dmi_no',
        'dmi_no',
        'discrepancies',
        'open_date_dmi',
        'otr_no_open',
        'sta_open_dmi',
        'mel_reff',
        'category',
        'closed_date_dmi',
        'otr_no_closed',
        'sta_closed_dmi',
        'status',
        'rectification_troubleshooting',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'open_date_dmi' => 'date',
            'closed_date_dmi' => 'date',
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

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
