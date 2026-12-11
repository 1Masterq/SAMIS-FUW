<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'counselling_appointment_id',
    'actor_id',
    'event',
    'from_status',
    'to_status',
    'metadata',
])]
class CounsellingAppointmentEvent extends Model
{
    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(CounsellingAppointment::class, 'counselling_appointment_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
