<?php

namespace App\Traits;

use App\Models\Background;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait HasBackground
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasBackground
{
    public function background(): BelongsTo
    {
        return $this->belongsTo(Background::class);
    }
}
