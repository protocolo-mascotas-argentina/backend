<?php

namespace App\Models;

use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One pair of a review list. It always points at a real pair row, a
 * {@see PetComparison} (lost↔found, MMS) or a {@see PetSightseeing}
 * (lost↔seen, MMA), so votes and the coincidence process keep working on the
 * same record the rest of the platform shows.
 *
 * The engine numbers are copied at the moment the pair was added: the email
 * and the page quote what the curator saw, even if the engine re-scores later.
 *
 * @property int $id
 * @property int $review_list_id
 * @property string $pairable_type
 * @property int $pairable_id
 * @property int $position
 * @property ?string $note
 * @property ?int $added_by_user_id
 * @property ?int $snapshot_match
 * @property ?float $snapshot_distance
 * @property ?int $snapshot_days
 * @property PetComparison|PetSightseeing|null $pairable
 */
class ReviewListEntry extends Model
{
    protected $fillable = [
        'review_list_id',
        'pairable_type',
        'pairable_id',
        'position',
        'note',
        'added_by_user_id',
        'snapshot_match',
        'snapshot_distance',
        'snapshot_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot_distance' => 'float',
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
    public function pairable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<ReviewListResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(ReviewListResponse::class);
    }

    /**
     * Everything a page or an email reads from a pair: both posts with their
     * pet, contact and place.
     *
     * @param  Builder<ReviewListEntry>|HasMany<ReviewListEntry, ReviewList>  $query
     */
    public static function withPair(Builder|HasMany $query): void
    {
        $query->with(['pairable' => function (MorphTo $morphTo): void {
            $morphTo->morphWith([
                PetComparison::class => ['lostPet.petable.media', 'lostPet.contact', 'lostPet.location', 'lostPet.user', 'foundPet.petable.media', 'foundPet.contact', 'foundPet.location', 'foundPet.user'],
                PetSightseeing::class => ['lostPet.petable.media', 'lostPet.contact', 'lostPet.location', 'lostPet.user', 'seenPet.petable.media', 'seenPet.contact', 'seenPet.location', 'seenPet.user'],
            ]);
        }]);
    }

    public function isSighting(): bool
    {
        return $this->pairable instanceof PetSightseeing;
    }

    public function kindLabel(): string
    {
        return $this->isSighting() ? 'Perdido ↔ Avistado' : 'Perdido ↔ Encontrado';
    }

    public function counterpartLabel(): string
    {
        return $this->isSighting() ? 'Avistado' : 'Encontrado';
    }

    public function reference(): string
    {
        return $this->pairable?->reference() ?? '—';
    }

    public function lostPost(): ?LostPet
    {
        return $this->pairable?->lostPet;
    }

    public function counterpartPost(): FoundPet|SeenPet|null
    {
        $pair = $this->pairable;

        return match (true) {
            $pair instanceof PetComparison => $pair->foundPet,
            $pair instanceof PetSightseeing => $pair->seenPet,
            default => null,
        };
    }

    /**
     * Both sides of the pair, the lost one first.
     *
     * @return array<int, LostPet|FoundPet|SeenPet>
     */
    public function posts(): array
    {
        return array_values(array_filter([$this->lostPost(), $this->counterpartPost()]));
    }

    /**
     * The side of the pair that is not the given post, or null when the post
     * is not part of it.
     */
    public function otherSideOf(Model $post): LostPet|FoundPet|SeenPet|null
    {
        if (! $this->involves($post)) {
            return null;
        }

        foreach ($this->posts() as $side) {
            if (! $side->is($post)) {
                return $side;
            }
        }

        return null;
    }

    public function involves(Model $post): bool
    {
        foreach ($this->posts() as $side) {
            if ($side->is($post)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A pair is still workable while both posts exist and are active: past
     * that, it stays on the list as a record, without voting or contacts.
     */
    public function isOpen(): bool
    {
        $posts = $this->posts();

        if (count($posts) !== 2) {
            return false;
        }

        foreach ($posts as $post) {
            if ($post->status !== PostStatus::ACTIVE->value) {
                return false;
            }
        }

        return true;
    }

    /**
     * Why a pair stopped being workable, in the words the families read.
     */
    public function closedLabel(): ?string
    {
        if ($this->isOpen()) {
            return null;
        }

        foreach ($this->posts() as $post) {
            if ($post->status === PostStatus::REUNITED->value) {
                return 'Cerrada: reunida';
            }
        }

        return 'Ya no disponible: una de las publicaciones se cerró';
    }

    /**
     * Whether the pair and both its posts still exist. A deleted post takes
     * the pair off every view.
     */
    public function isVisible(): bool
    {
        return count($this->posts()) === 2;
    }
}
