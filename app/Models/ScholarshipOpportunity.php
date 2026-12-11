<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'created_by',
    'title',
    'description',
    'eligibility_criteria',
    'award_amount',
    'academic_session',
    'opens_at',
    'closes_at',
    'status',
])]
class ScholarshipOpportunity extends Model
{
    protected function casts(): array
    {
        return [
            'award_amount' => 'decimal:2',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ScholarshipCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class);
    }
}
