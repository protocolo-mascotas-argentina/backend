<?php

namespace App\Models;

use Database\Factories\CalcoAccessBlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keeps one account away from the calco print files (after a resold or
 * altered calco, say) without banning it from the rest of the site.
 *
 * @property int $id
 * @property int $user_id
 * @property string $reason
 * @property int|null $blocked_by
 * @property-read User $user
 * @property-read User|null $blocker
 */
class CalcoAccessBlock extends Model
{
    /** @use HasFactory<CalcoAccessBlockFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reason',
        'blocked_by',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }
}
