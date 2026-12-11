<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['counselling_appointment_id', 'counsellor_id', 'encrypted_notes'])]
class CounsellingNote extends Model
{
    protected function casts(): array
    {
        return ['encrypted_notes' => 'encrypted'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(CounsellingAppointment::class, 'counselling_appointment_id');
    }

    public function counsellor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counsellor_id');
    }
}
