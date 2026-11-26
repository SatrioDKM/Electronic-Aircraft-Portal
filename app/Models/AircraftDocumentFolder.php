<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AircraftDocumentFolder extends Model
{
    use HasFactory;

    protected $fillable = [
        'aircraft_id',
        'code',
        'name',
        'owner_division',
        'is_view_only_for_others',
        'is_missing',
    ];

    protected function casts(): array
    {
        return [
            'is_view_only_for_others' => 'boolean',
            'is_missing' => 'boolean',
        ];
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class, 'aircraft_document_folder_id');
    }

    public function isAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasRole('Super Admin') || strcasecmp((string) $user->division, 'System') === 0;
    }

    public function isOwnedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        return strcasecmp((string) $user->division, $this->owner_division) === 0
            || $user->hasRole($this->owner_division);
    }

    public function canView(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->isAdmin($user) || $this->is_view_only_for_others) {
            return true;
        }

        return $this->isOwnedBy($user);
    }

    public function canEdit(?User $user): bool
    {
        return $this->isOwnedBy($user);
    }
}
