<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_id',
    'submitted_by',
    'actual_attendance',
    'actual_cost',
    'summary',
    'issues',
    'submitted_at',
])]
class EventCompletionReport extends Model
{
    protected function casts(): array
    {
        return [
            'actual_attendance' => 'integer',
            'actual_cost' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
