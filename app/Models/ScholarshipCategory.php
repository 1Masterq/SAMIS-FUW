<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'label', 'is_active'])]
class ScholarshipCategory extends Model
{
    public function opportunities(): HasMany
    {
        return $this->hasMany(ScholarshipOpportunity::class, 'category_id');
    }
}
