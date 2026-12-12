<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PageHit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ip_address',
        'hit_at',
        'identifier',
    ];
}
