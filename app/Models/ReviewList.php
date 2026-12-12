<?php

namespace App\Models;

use App\Traits\HasPublicReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * Lista de revisión: pairs of posts the team puts in front of the families
 * involved, so each one can say whether it is their pet without waiting for a
 * moderator. Disposable by design: it expires and is purged.
 *
 * The opaque ulid is the only handle a stranger ever sees (guest view); the
 * numeric id stays internal and only reaches people as the MML reference.
 *
 * @property int $id
 * @property string $ulid
 * @property string $title
 * @property ?string $public_note
 * @property ?string $internal_note
 * @property ?int $focus_pet_id
 * @property ?int $created_by_user_id
 * @property bool $guest_view_enabled
 * @property ?Carbon $sent_at
 * @property Carbon $expires_at
 */
class ReviewList extends Model
{
    use HasPublicReference;
    use HasUlids;

    protected $fillable = [
        'title',
        'public_note',
        'internal_note',
        'focus_pet_id',
        'created_by_user_id',
        'guest_view_enabled',
        'sent_at',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'guest_view_enabled' => 'boolean',
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * The primary key stays numeric; the ulid lives in its own column.
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public static function referencePrefix(): string
    {
        return 'MML';
    }

    /**
     * @return HasMany<ReviewListEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(ReviewListEntry::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<ReviewListRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(ReviewListRecipient::class);
    }

    /**
     * Every answer the families gave, across all pairs of the list.
     *
     * @return HasManyThrough<ReviewListResponse, ReviewListEntry, $this>
     */
    public function responses(): HasManyThrough
    {
        return $this->hasManyThrough(ReviewListResponse::class, ReviewListEntry::class);
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function focusPet(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'focus_pet_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * The name of the pet the list was built for, when its post has one.
     */
    public function focusPetName(): ?string
    {
        $pet = $this->focusPet;
        $post = $pet === null ? null : ($pet->lostPet ?? $pet->foundPet ?? $pet->seenPet);
        $name = trim((string) $post?->getAttribute('pet_name'));

        return $name === '' ? null : $name;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isAlive(): bool
    {
        return ! $this->isExpired();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isExpired() => 'Vencida',
            $this->sent_at !== null => 'Enviada',
            default => 'Borrador',
        };
    }

    public function statusBadgeClass(): string
    {
        return match (true) {
            $this->isExpired() => 'dui-badge-ghost',
            $this->sent_at !== null => 'dui-badge-success',
            default => 'dui-badge-info',
        };
    }

    public function guestUrl(): string
    {
        return route('review-lists.guest', $this);
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /**
     * @param  Builder<ReviewList>  $query
     * @return Builder<ReviewList>
     */
    public function scopeAlive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Lists the community can open and vote on: alive, shared through the
     * guest view and holding at least one pair.
     *
     * @param  Builder<ReviewList>  $query
     * @return Builder<ReviewList>
     */
    public function scopeOpenForVotes(Builder $query): Builder
    {
        return $query->alive()->where('guest_view_enabled', true)->has('entries');
    }

    /**
     * Lists built for a pet or holding one of its pairs, whichever side it is on.
     *
     * @param  Builder<ReviewList>  $query
     * @return Builder<ReviewList>
     */
    public function scopeInvolvingPet(Builder $query, int $petId): Builder
    {
        $comparisonIds = PetComparison::query()
            ->whereHas('lostPet', fn (Builder $post) => $post->where('petable_id', $petId))
            ->orWhereHas('foundPet', fn (Builder $post) => $post->where('petable_id', $petId))
            ->select('id');

        $sightingIds = PetSightseeing::query()
            ->whereHas('lostPet', fn (Builder $post) => $post->where('petable_id', $petId))
            ->orWhereHas('seenPet', fn (Builder $post) => $post->where('petable_id', $petId))
            ->select('id');

        return $query->where(fn (Builder $lists) => $lists
            ->where('focus_pet_id', $petId)
            ->orWhereHas('entries', fn (Builder $entries) => $entries
                ->where(fn (Builder $pairs) => $pairs
                    ->where(fn (Builder $pair) => $pair->where('pairable_type', (new PetComparison)->getMorphClass())->whereIn('pairable_id', $comparisonIds))
                    ->orWhere(fn (Builder $pair) => $pair->where('pairable_type', (new PetSightseeing)->getMorphClass())->whereIn('pairable_id', $sightingIds)))));
    }

    /**
     * The single search box of the workbench: a list code (MML), a pair code
     * (MMS, MMA), a pet code (MMN), bare digits for a list, or words of a
     * title.
     *
     * @param  Builder<ReviewList>  $query
     * @return Builder<ReviewList>
     */
    public function scopeSearch(Builder $query, string $input): Builder
    {
        $input = trim($input);

        return match (true) {
            static::isReference($input), ctype_digit($input) => $query->whereKey(static::parseReference($input)),
            PetComparison::isReference($input) => $query->whereHas('entries', fn (Builder $entries) => $entries
                ->where('pairable_type', (new PetComparison)->getMorphClass())
                ->where('pairable_id', PetComparison::parseReference($input))),
            PetSightseeing::isReference($input) => $query->whereHas('entries', fn (Builder $entries) => $entries
                ->where('pairable_type', (new PetSightseeing)->getMorphClass())
                ->where('pairable_id', PetSightseeing::parseReference($input))),
            Pet::isReference($input) => $query->involvingPet((int) Pet::parseReference($input)),
            default => $query->where('title', 'like', '%'.$input.'%'),
        };
    }

    /**
     * Lists whose grace period after expiry is over and can be dropped.
     *
     * @param  Builder<ReviewList>  $query
     * @return Builder<ReviewList>
     */
    public function scopePurgeable(Builder $query): Builder
    {
        return $query->where('expires_at', '<', now()->subDays((int) config('biz.review_lists.purge_after_days', 7)));
    }
}
