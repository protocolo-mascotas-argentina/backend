<?php

namespace App\Traits;

use App\Models\Link;

/**
 * Trait HasLinks
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasLinks
{
    public function links()
    {
        return $this->morphMany(Link::class, 'linkable');
    }
}
