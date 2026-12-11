<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'scholarship_opportunity_id',
    'applicant_id',
    'status',
    'eligibility_status',
    'application_response',
    'decision_reason',
    'submitted_at',
])]
class ScholarshipApplication extends Model
{
    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(ScholarshipOpportunity::class, 'scholarship_opportunity_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ScholarshipApplicationReview::class);
    }

    public function award(): HasOne
    {
        return $this->hasOne(ScholarshipAward::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
