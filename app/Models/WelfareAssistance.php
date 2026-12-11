<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'welfare_request_id',
    'recorded_by',
    'assistance_type',
    'description',
    'amount',
    'status',
    'delivered_at',
    'student_confirmed_at',
])]
class WelfareAssistance extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'delivered_at' => 'datetime',
            'student_confirmed_at' => 'datetime',
        ];
    }

    public function welfareRequest(): BelongsTo
    {
        return $this->belongsTo(WelfareRequest::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
