<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'category_id',
    'created_by',
    'approved_by',
    'registration_code',
    'name',
    'purpose',
    'faculty',
    'department',
    'adviser_name',
    'status',
    'approved_at',
])]
class Organisation extends Model
{
    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(OrganisationCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function executives(): HasMany
    {
        return $this->hasMany(OrganisationExecutive::class);
    }

    public function executiveUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organisation_executives')
            ->withPivot(['position', 'status', 'starts_at', 'ends_at'])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganisationMembership::class);
    }

    public function memberUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organisation_memberships')
            ->withPivot(['status', 'requested_at', 'joined_at'])
            ->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(OrganisationReview::class);
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(OrganisationRenewal::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
