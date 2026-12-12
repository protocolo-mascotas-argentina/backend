<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * When the phone network last moved a post up the wall, apart from the
 * family's own bumps.
 *
 * @property int $id
 * @property string $post_type
 * @property int $post_id
 * @property Carbon $bumped_at
 */
class PostNetworkBump extends Model
{
    protected $fillable = [
        'post_type',
        'post_id',
        'bumped_at',
    ];

    protected function casts(): array
    {
        return [
            'bumped_at' => 'datetime',
        ];
    }
}
