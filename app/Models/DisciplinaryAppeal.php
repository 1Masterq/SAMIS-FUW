<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'disciplinary_case_id',
    'appellant_id',
    'decided_by',
    'grounds',
    'status',
    'outcome',
    'decided_at',
])]
class DisciplinaryAppeal extends Model
{
    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function disciplinaryCase(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryCase::class);
    }

    public function appellant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appellant_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
