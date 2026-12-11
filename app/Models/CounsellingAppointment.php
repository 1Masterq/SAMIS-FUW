<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'availability_slot_id',
    'student_id',
    'counsellor_id',
    'category_id',
    'student_message',
    'status',
])]
class CounsellingAppointment extends Model
{
    protected function casts(): array
    {
        return ['student_message' => 'encrypted'];
    }

    public function availabilitySlot(): BelongsTo
    {
        return $this->belongsTo(CounsellingAvailabilitySlot::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function counsellor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counsellor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CounsellingCategory::class, 'category_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CounsellingAppointmentEvent::class);
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(CounsellingAppointmentReschedule::class);
    }

    public function confidentialNote(): HasOne
    {
        return $this->hasOne(CounsellingNote::class);
    }
}
