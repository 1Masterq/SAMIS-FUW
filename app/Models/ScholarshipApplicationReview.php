<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'scholarship_application_id',
    'reviewer_id',
    'eligibility_assessment',
    'score',
    'comments',
])]
class ScholarshipApplicationReview extends Model
{
    protected function casts(): array
    {
        return ['score' => 'decimal:2'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'scholarship_application_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
