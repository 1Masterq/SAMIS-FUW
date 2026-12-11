<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'category_id',
    'reported_by',
    'respondent_id',
    'assigned_investigator_id',
    'assigned_security_id',
    'closed_by',
    'reference',
    'status',
    'is_anonymous_report',
    'incident_at',
    'location',
    'description',
    'assigned_at',
    'due_at',
    'closed_at',
])]
class DisciplinaryCase extends Model
{
    protected function casts(): array
    {
        return [
            'is_anonymous_report' => 'boolean',
            'incident_at' => 'datetime',
            'assigned_at' => 'datetime',
            'due_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryCategory::class, 'category_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_investigator_id');
    }

    public function securityContact(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_security_id');
    }

    public function investigations(): HasMany
    {
        return $this->hasMany(DisciplinaryInvestigationRecord::class);
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(DisciplinaryHearing::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(DisciplinaryDecision::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(DisciplinaryAppeal::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
