<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'division',
        'position',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function flightLogs(): HasMany
    {
        return $this->hasMany(FlightLog::class, 'recorded_by');
    }

    public function partHistories(): HasMany
    {
        return $this->hasMany(PartHistory::class, 'recorded_by');
    }

    public function workPackages(): HasMany
    {
        return $this->hasMany(WorkPackage::class, 'created_by');
    }

    public function completedJobCards(): HasMany
    {
        return $this->hasMany(JobCard::class, 'completed_by');
    }

    public function inspectedJobCards(): HasMany
    {
        return $this->hasMany(JobCard::class, 'inspected_by');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class, 'uploaded_by');
    }

    public function approvedDocuments(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class, 'approved_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
