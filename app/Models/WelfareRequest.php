<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'category_id',
    'student_id',
    'assigned_officer_id',
    'approved_by',
    'reference',
    'urgency',
    'status',
    'description',
    'requested_amount',
    'approved_amount',
    'decision_reason',
    'submitted_at',
    'decided_at',
])]
class WelfareRequest extends Model
{
    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WelfareCategory::class, 'category_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_officer_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(WelfareAssessment::class);
    }

    public function assistance(): HasMany
    {
        return $this->hasMany(WelfareAssistance::class);
    }

    public function confidentialNotes(): HasMany
    {
        return $this->hasMany(WelfareCaseNote::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
