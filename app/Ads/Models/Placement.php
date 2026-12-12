<?php

namespace App\Ads\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Placement extends Model
{
    protected $fillable = ['slug', 'description'];

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }
}
