<?php

namespace App\Models;

use Database\Factories\ContactUnlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A family member looking at the contact details of a post that matches one
 * they run. One row per person and target post: looking again never counts
 * twice against the caps. The row is a log, never a grant — whether the
 * details are still shown is decided live by ContactUnlockGate.
 *
 * @property int $id
 * @property int $user_id
 * @property string $viewer_post_type
 * @property int $viewer_post_id
 * @property string $target_post_type
 * @property int $target_post_id
 * @property string $pair_type
 * @property int $pair_id
 */
class ContactUnlock extends Model
{
    /** @use HasFactory<ContactUnlockFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'viewer_post_type',
        'viewer_post_id',
        'target_post_type',
        'target_post_id',
        'pair_type',
        'pair_id',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function viewerPost(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function targetPost(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function pair(): MorphTo
    {
        return $this->morphTo();
    }
}
