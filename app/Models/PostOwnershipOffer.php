<?php

namespace App\Models;

use App\Enums\PostOwnershipOfferOrigin;
use App\Services\Ownership\PostOwnershipTransfer;
use Database\Factories\PostOwnershipOfferFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A pet post being handed to another account: an offer the recipient accepts
 * or declines, or a handover the team made at once (accepted when created).
 * Rows are never deleted, so they are also the post's ownership history.
 * Every rule lives in {@see PostOwnershipTransfer}.
 *
 * @property int $id
 * @property string $post_type
 * @property int $post_id
 * @property PostOwnershipOfferOrigin $origin
 * @property ?int $from_user_id holder when the offer was made, null on posts nobody held
 * @property int $to_user_id
 * @property ?int $offered_by_user_id
 * @property string $reason
 * @property bool $keep_previous_holder whether the former holder stays in the family as co-manager
 * @property bool $use_recipient_contact whether the post shows the recipient's contact details from then on
 * @property bool $ignore_lost_post_limit
 * @property Carbon $expires_at
 * @property ?Carbon $accepted_at
 * @property ?Carbon $declined_at
 * @property ?Carbon $cancelled_at
 * @property ?int $cancelled_by_user_id
 * @property Carbon $created_at
 * @property-read LostPet|FoundPet|SeenPet|null $post
 * @property-read ?User $fromUser
 * @property-read User $toUser
 * @property-read ?User $offeredBy
 * @property-read ?User $cancelledBy
 */
class PostOwnershipOffer extends Model
{
    /** @use HasFactory<PostOwnershipOfferFactory> */
    use HasFactory;

    protected $fillable = [
        'post_type',
        'post_id',
        'origin',
        'from_user_id',
        'to_user_id',
        'offered_by_user_id',
        'reason',
        'keep_previous_holder',
        'use_recipient_contact',
        'ignore_lost_post_limit',
        'expires_at',
        'accepted_at',
        'declined_at',
        'cancelled_at',
        'cancelled_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => PostOwnershipOfferOrigin::class,
            'keep_previous_holder' => 'boolean',
            'use_recipient_contact' => 'boolean',
            'ignore_lost_post_limit' => 'boolean',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
            'cancelled_at' => 'datetime',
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
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function offeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'offered_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    /**
     * Offers nobody has answered, withdrawn or let run out yet.
     *
     * @param  Builder<PostOwnershipOffer>  $query
     * @return Builder<PostOwnershipOffer>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')
            ->whereNull('declined_at')
            ->whereNull('cancelled_at')
            ->where('expires_at', '>', now());
    }

    /**
     * @param  Builder<PostOwnershipOffer>  $query
     * @return Builder<PostOwnershipOffer>
     */
    public function scopeForPost(Builder $query, Model $post): Builder
    {
        return $query->where('post_type', $post->getMorphClass())->where('post_id', $post->getKey());
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null
            && $this->declined_at === null
            && $this->cancelled_at === null
            && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'Traspasado',
            $this->declined_at !== null => 'Rechazado',
            $this->cancelled_at !== null => 'Cancelado',
            $this->expires_at->isPast() => 'Vencido',
            default => 'Esperando respuesta',
        };
    }
}
