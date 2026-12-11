<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'disciplinary_case_id',
    'recommended_by',
    'approved_by',
    'proposed_outcome',
    'reasoning',
    'approved_outcome',
    'approval_notes',
    'approval_status',
    'decided_at',
])]
class DisciplinaryDecision extends Model
{
    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function disciplinaryCase(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryCase::class);
    }

    public function recommender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
