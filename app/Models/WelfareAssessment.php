<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'welfare_request_id',
    'assessor_id',
    'recommendation',
    'recommended_amount',
    'summary',
])]
class WelfareAssessment extends Model
{
    protected function casts(): array
    {
        return ['recommended_amount' => 'decimal:2'];
    }

    public function welfareRequest(): BelongsTo
    {
        return $this->belongsTo(WelfareRequest::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}
