<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * How long one person has spent watching a case's review, for the summary.
 *
 * @property int $id
 * @property int $lost_pet_id
 * @property int $user_id
 * @property int $seconds_watched
 * @property Carbon|null $last_watched_at
 */
class CaseReviewViewer extends Model
{
    protected $fillable = [
        'lost_pet_id',
        'user_id',
        'seconds_watched',
        'last_watched_at',
    ];

    protected function casts(): array
    {
        return [
            'last_watched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
