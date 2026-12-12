<?php

namespace App\Models;

use App\Enums\InstagramPostStatus;
use App\Enums\InstagramScheduleOrigin;
use Database\Factories\InstagramPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One case sent to our Instagram account: the caption as it went out, who
 * sent it and, once Meta answers, the media id and its public link. Rows are
 * the history and the guard against publishing the same case twice.
 *
 * @property int $id
 * @property int $pet_id
 * @property ?int $user_id
 * @property InstagramPostStatus $status
 * @property ?Carbon $scheduled_for when the queue sends it; kept after it goes out
 * @property bool $schedule_pinned staff fixed the time: reordering and repacking leave it
 * @property ?InstagramScheduleOrigin $schedule_origin queued by itself; null when staff queued it
 * @property list<int>|null $gathering_ids gatherings staff chose for a scheduled post; null picks them when it goes out
 * @property string $caption
 * @property bool $forced
 * @property int $photos
 * @property list<string>|null $photo_keys photos kept on the preview, in order; null means all
 * @property ?string $photo_tag Instagram username tagged on the first photo
 * @property ?string $collaborator Instagram username invited to share the post
 * @property ?string $media_id
 * @property ?string $permalink
 * @property ?string $error
 * @property ?Carbon $published_at
 * @property ?Carbon $removed_at deleted by hand in the Instagram app
 * @property ?int $removed_by
 * @property ?Carbon $reunion_comment_queued_at when the "volvió a casa" comment was handed to the queue
 * @property ?string $reunion_comment_id
 * @property ?string $reunion_comment_error
 * @property ?Carbon $reunion_commented_at
 * @property Carbon $created_at
 */
class InstagramPost extends Model
{
    /** @use HasFactory<InstagramPostFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id',
        'user_id',
        'status',
        'scheduled_for',
        'schedule_pinned',
        'schedule_origin',
        'caption',
        'forced',
        'photos',
        'photo_keys',
        'photo_tag',
        'collaborator',
        'gathering_ids',
        'media_id',
        'permalink',
        'error',
        'published_at',
        'removed_at',
        'removed_by',
        'reunion_comment_queued_at',
        'reunion_comment_id',
        'reunion_comment_error',
        'reunion_commented_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => InstagramPostStatus::class,
            'scheduled_for' => 'datetime',
            'schedule_pinned' => 'boolean',
            'schedule_origin' => InstagramScheduleOrigin::class,
            'gathering_ids' => 'array',
            'forced' => 'boolean',
            'photos' => 'integer',
            'photo_keys' => 'array',
            'published_at' => 'datetime',
            'removed_at' => 'datetime',
            'reunion_comment_queued_at' => 'datetime',
            'reunion_commented_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Gatherings invited to share the post.
     *
     * @return HasMany<InstagramPostCollaborator, $this>
     */
    public function collaborators(): HasMany
    {
        return $this->hasMany(InstagramPostCollaborator::class);
    }

    /**
     * Published, still up, and with a link people can open.
     *
     * @param  Builder<InstagramPost>  $query
     * @return Builder<InstagramPost>
     */
    public function scopeLinkable(Builder $query): Builder
    {
        return $query->where('status', InstagramPostStatus::Published)->whereNotNull('permalink')->whereNull('removed_at');
    }

    /**
     * Still up on Instagram although the family has since said no: staff must
     * delete them by hand.
     *
     * @param  Builder<InstagramPost>  $query
     * @return Builder<InstagramPost>
     */
    public function scopeAwaitingRemoval(Builder $query): Builder
    {
        $optedOut = fn (Builder $post) => $post->whereNotNull('instagram_opted_out_at');

        return $query
            ->where('status', InstagramPostStatus::Published)
            ->whereNull('removed_at')
            ->whereHas('pet', fn (Builder $pet) => $pet
                ->whereHas('lostPet', $optedOut)
                ->orWhereHas('foundPet', $optedOut)
                ->orWhereHas('seenPet', $optedOut));
    }

    /**
     * Published, on its way or scheduled: all mean the case is already out.
     *
     * @param  Builder<InstagramPost>  $query
     * @return Builder<InstagramPost>
     */
    public function scopeOut(Builder $query): Builder
    {
        return $query->whereIn('status', [InstagramPostStatus::Scheduled, InstagramPostStatus::Pending, InstagramPostStatus::Published]);
    }

    /**
     * A queued case that failed or was skipped can go back to the queue.
     */
    public function canBeRescheduled(): bool
    {
        return $this->scheduled_for !== null && in_array($this->status, [InstagramPostStatus::Failed, InstagramPostStatus::Skipped], true);
    }

    /**
     * Waiting in the posting queue, soonest first.
     *
     * @param  Builder<InstagramPost>  $query
     * @return Builder<InstagramPost>
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', InstagramPostStatus::Scheduled)->orderBy('scheduled_for')->orderBy('id');
    }
}
