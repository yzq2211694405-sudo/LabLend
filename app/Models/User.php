<?php

namespace App\Models;

use Database\Factories\UserFactory;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'matric_staff_no', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    public function labBookings(): HasMany
    {
        return $this->hasMany(LabBooking::class);
    }

    public function equipmentLoans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class);
    }

    public function reviewedBookings(): HasMany
    {
        return $this->hasMany(LabBooking::class, 'approved_by');
    }

    public function reviewedLoans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class, 'approved_by');
    }

    public function reportedFaults(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class, 'reported_by');
    }

    public function resolvedFaults(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class, 'resolved_by');
    }
}
