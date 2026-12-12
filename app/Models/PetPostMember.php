<?php

namespace App\Models;

use App\Services\Family\PostFamily;
use Database\Factories\PetPostMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A co-manager of a lost or found post: someone the holder invited to run the
 * search with them. Leaving or being removed soft-deletes the row so the
 * history stays; every rule lives in {@see PostFamily}.
 *
 * @property int $id
 * @property string $post_type
 * @property int $post_id
 * @property int $user_id
 * @property ?int $added_by_user_id
 * @property Carbon $joined_at
 * @property ?Carbon $transfer_offered_at
 * @property ?Carbon $was_holder_at set on the row of a former holder, so the post keeps counting against their lost post allowance
 * @property ?Carbon $deleted_at
 * @property-read LostPet|FoundPet|null $post
 * @property-read User $user
 * @property-read ?User $addedBy
 */
class PetPostMember extends Model
{
    /** @use HasFactory<PetPostMemberFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'post_type',
        'post_id',
        'user_id',
        'added_by_user_id',
        'joined_at',
        'transfer_offered_at',
        'was_holder_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'transfer_offered_at' => 'datetime',
            'was_holder_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function post(): MorphTo
    {
        return $this->morphTo();
    }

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
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_user_id');
    }
}
