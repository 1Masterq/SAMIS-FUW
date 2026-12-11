<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'counselling_appointment_id',
    'proposed_slot_id',
    'requested_by',
    'decided_by',
    'status',
    'reason',
    'decision_notes',
    'decided_at',
])]
class CounsellingAppointmentReschedule extends Model
{
    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(CounsellingAppointment::class, 'counselling_appointment_id');
    }

    public function proposedSlot(): BelongsTo
    {
        return $this->belongsTo(CounsellingAvailabilitySlot::class, 'proposed_slot_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
