<?php

namespace App\Models;

use App\Contracts\PetPost;
use App\Enums\ConversationKind;
use App\Enums\PetPostAbility;
use App\Utils\Enums\PostStatus;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A thread in the internal inbox. Post threads join whoever wrote first (the
 * starter) with the family that owns the post; staff threads join a member
 * with the team, whose read state lives on the conversation itself because
 * any moderator may answer.
 *
 * @property int $id
 * @property ConversationKind $kind
 * @property ?string $subject_type
 * @property ?int $subject_id
 * @property ?int $starter_id
 * @property ?int $staff_last_read_message_id
 * @property ?Carbon $last_message_at
 */
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    /**
     * Statuses that close a post to new conversations. Threads already open
     * stay repliable: a family that just reunited may still owe a thank-you.
     *
     * @var array<int, string>
     */
    public const CLOSED_POST_STATUSES = [
        PostStatus::REUNITED->value,
        PostStatus::DECEASED->value,
        PostStatus::ADOPTED->value,
        PostStatus::DESISTED->value,
    ];

    protected $fillable = [
        'kind',
        'subject_type',
        'subject_id',
        'starter_id',
        'staff_last_read_message_id',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => ConversationKind::class,
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * The post the conversation is about, when it is a post or legacy thread.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'starter_id');
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * @param  Builder<Conversation>  $query
     * @return Builder<Conversation>
     */
    public function scopeForParticipant(Builder $query, User $user): Builder
    {
        return $query->whereHas('participants', fn (Builder $q) => $q->where('user_id', $user->id));
    }

    public function isPostThread(): bool
    {
        return $this->kind === ConversationKind::Post;
    }

    public function isStaffThread(): bool
    {
        return $this->kind === ConversationKind::Staff;
    }

    public function isLegacy(): bool
    {
        return $this->kind === ConversationKind::Legacy;
    }

    /**
     * The post behind the thread, or null when it was deleted or never had one.
     */
    public function post(): ?PetPost
    {
        $subject = $this->subject;

        return $subject instanceof PetPost ? $subject : null;
    }

    public function pet(): ?Pet
    {
        $post = $this->post();
        $pet = $post instanceof Model ? $post->getRelationValue('petable') : null;

        return $pet instanceof Pet ? $pet : null;
    }

    /**
     * The family behind the post, when the post is linked to an account.
     */
    public function postOwner(): ?User
    {
        $post = $this->post();
        $owner = $post instanceof Model ? $post->getRelationValue('user') : null;

        return $owner instanceof User ? $owner : null;
    }

    /**
     * Whether the member answers for the post: its holder or a co-manager,
     * unless they are the one who opened the thread.
     */
    public function isFamilySide(User $user): bool
    {
        if (! $this->isPostThread() && ! $this->isLegacy()) {
            return false;
        }

        $post = $this->post();

        return $post instanceof Model
            && $this->starter_id !== $user->id
            && $user->can(PetPostAbility::Manage, $post);
    }

    /**
     * Whoever is on the other side of the thread from the given member.
     */
    public function counterpartOf(User $user): ?User
    {
        if (! $this->isPostThread() && ! $this->isLegacy()) {
            return null;
        }

        if ($this->isFamilySide($user)) {
            return $this->starter;
        }

        return $this->postOwner();
    }

    public function participantFor(User $user): ?ConversationParticipant
    {
        return $this->participants->firstWhere('user_id', $user->id);
    }

    public function isUnreadFor(User $user): bool
    {
        $participant = $this->participantFor($user);

        if (! $participant instanceof ConversationParticipant) {
            return false;
        }

        return $this->messages()
            ->where('id', '>', (int) $participant->last_read_message_id)
            ->authoredByOthersThan($user)
            ->exists();
    }

    /**
     * Whether a member wrote last and no moderator has looked since.
     */
    public function isUnreadForStaff(): bool
    {
        return $this->messages()
            ->where('id', '>', (int) $this->staff_last_read_message_id)
            ->where('sent_as_staff', false)
            ->exists();
    }
}
