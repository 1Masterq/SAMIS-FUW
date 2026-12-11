<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'status', 'activated_at', 'suspended_at', 'deactivated_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_DEACTIVATED = 'deactivated';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_SUSPENDED,
        self::STATUS_DEACTIVATED,
    ];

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
            'activated_at' => 'datetime',
            'suspended_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function createdOrganisations(): HasMany
    {
        return $this->hasMany(Organisation::class, 'created_by');
    }

    public function organisationsAsExecutive(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class, 'organisation_executives')
            ->withPivot(['position', 'status', 'starts_at', 'ends_at'])
            ->withTimestamps();
    }

    public function organisationsAsMember(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class, 'organisation_memberships')
            ->withPivot(['status', 'requested_at', 'joined_at'])
            ->withTimestamps();
    }

    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    public function counsellingAppointmentsAsStudent(): HasMany
    {
        return $this->hasMany(CounsellingAppointment::class, 'student_id');
    }

    public function counsellingAppointmentsAsCounsellor(): HasMany
    {
        return $this->hasMany(CounsellingAppointment::class, 'counsellor_id');
    }

    public function hasRole(string ...$names): bool
    {
        return $this->roles()->whereIn('roles.name', $names)->exists();
    }

    public function hasPermission(string $name): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('permissions.name', $name))
            ->exists();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
