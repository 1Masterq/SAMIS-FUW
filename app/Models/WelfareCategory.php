<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'label', 'is_active'])]
class WelfareCategory extends Model
{
    public function requests(): HasMany
    {
        return $this->hasMany(WelfareRequest::class, 'category_id');
    }
}
