<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['welfare_request_id', 'author_id', 'content'])]
class WelfareCaseNote extends Model
{
    protected function casts(): array
    {
        return ['content' => 'encrypted'];
    }

    public function welfareRequest(): BelongsTo
    {
        return $this->belongsTo(WelfareRequest::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
