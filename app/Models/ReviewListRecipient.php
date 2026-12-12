<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * A family a review list was sent to, always through one of its own posts:
 * the recipient only ever sees the pairs that involve that post, and the
 * contact details of the other side of each one.
 *
 * Access is a short-lived signed link. Once it lapses the contact details are
 * protected again, and the family can ask for a fresh one to its own inbox.
 *
 * @property int $id
 * @property int $review_list_id
 * @property string $post_type
 * @property int $post_id
 * @property ?int $user_id
 * @property ?int $contact_id
 * @property ?string $email
 * @property ?string $name
 * @property int $sends_count
 * @property ?Carbon $last_sent_at
 * @property ?Carbon $link_requested_at
 * @property ?Carbon $last_seen_at
 * @property LostPet|FoundPet|SeenPet|null $post
 */
class ReviewListRecipient extends Model
{
    protected $fillable = [
        'review_list_id',
        'post_type',
        'post_id',
        'user_id',
        'contact_id',
        'email',
        'name',
        'sends_count',
        'last_sent_at',
        'link_requested_at',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_sent_at' => 'datetime',
            'link_requested_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ReviewList, $this>
     */
    public function reviewList(): BelongsTo
    {
        return $this->belongsTo(ReviewList::class);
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
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return HasMany<ReviewListResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(ReviewListResponse::class);
    }

    public function isLostSide(): bool
    {
        return $this->post_type === (new LostPet)->getMorphClass();
    }

    public function sideLabel(): string
    {
        return match ($this->post_type) {
            (new LostPet)->getMorphClass() => 'Perdido',
            (new FoundPet)->getMorphClass() => 'Encontrado',
            (new SeenPet)->getMorphClass() => 'Avistado',
            default => '—',
        };
    }

    /**
     * The question the page and the email ask, worded for who reads it: the
     * family that lost the pet, or the person who found or saw one.
     */
    public function question(): string
    {
        return match ($this->post_type) {
            (new FoundPet)->getMorphClass() => '¿Es la mascota que encontraste?',
            (new SeenPet)->getMorphClass() => '¿Es la mascota que viste?',
            default => '¿Reconocés a tu mascota?',
        };
    }

    public function isSeenSide(): bool
    {
        return $this->post_type === (new SeenPet)->getMorphClass();
    }

    public function isFoundSide(): bool
    {
        return $this->post_type === (new FoundPet)->getMorphClass();
    }

    public function greeting(): string
    {
        $name = trim((string) $this->name);

        return $name !== '' ? "Hola {$name}," : 'Hola,';
    }

    /**
     * The page and email title: the pet the list was put together for, by
     * its name when the post has one.
     */
    public function headline(): string
    {
        $petName = trim((string) $this->post?->getAttribute('pet_name'));

        return 'Lista de similitudes para '.($petName !== '' ? $petName : 'tu publicación');
    }

    public function displayName(): string
    {
        return $this->name ?: 'Familia';
    }

    /**
     * A fresh personal link. It never outlives the list itself.
     */
    public function signedUrl(): string
    {
        $expiresAt = now()->addHours((int) config('biz.review_lists.link_hours', 72));
        $listExpiresAt = $this->reviewList->expires_at;

        return URL::temporarySignedRoute(
            'review-lists.recipient.show',
            $expiresAt->min($listExpiresAt),
            ['reviewList' => $this->reviewList, 'recipient' => $this->id],
        );
    }

    /**
     * Whether the family may ask for another link now: a guessable id must not
     * become a way to flood somebody's inbox.
     */
    public function mayRequestLink(): bool
    {
        if ($this->email === null) {
            return false;
        }

        return $this->link_requested_at === null
            || $this->link_requested_at->lt(now()->subMinutes((int) config('biz.review_lists.link_request_cooldown_minutes', 15)));
    }
}
