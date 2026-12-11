<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'label', 'is_active'])]
class CounsellingCategory extends Model
{
    public function appointments(): HasMany
    {
        return $this->hasMany(CounsellingAppointment::class, 'category_id');
    }
}
