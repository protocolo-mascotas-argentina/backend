<?php

namespace App\Models;

use Database\Factories\MatchingShowcaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * A lost case picked by staff to illustrate, on /como-funciona, how the
 * matching engine narrows every found and seen post down to a handful of
 * look-alikes.
 *
 * The snapshot is frozen at build time (see ShowcaseBuilder): the public page
 * only replays it, so showing a case costs no queries and no AI spend. The
 * media and posts it references are kept apart so a later deletion or a photo
 * made private can flag the showcase stale and pull it from the page.
 *
 * @property int $id
 * @property int $lost_pet_id
 * @property array<string, mixed>|null $snapshot
 * @property array<int, string>|null $warnings
 * @property array<int, int>|null $media_ids
 * @property array<int, string>|null $post_refs
 * @property int $position
 * @property bool $owner_consulted
 * @property Carbon|null $published_at
 * @property Carbon|null $stale_at
 * @property string|null $stale_reason
 * @property Carbon|null $build_requested_at
 * @property Carbon|null $built_at
 * @property string|null $build_error
 * @property int|null $created_by_user_id
 * @property-read LostPet $lostPet
 */
class MatchingShowcase extends Model
{
    /** @use HasFactory<MatchingShowcaseFactory> */
    use HasFactory;

    public const PUBLIC_CACHE_KEY = 'how-it-works:matching-showcases';

    protected $fillable = [
        'lost_pet_id',
        'snapshot',
        'warnings',
        'media_ids',
        'post_refs',
        'position',
        'owner_consulted',
        'published_at',
        'stale_at',
        'stale_reason',
        'build_requested_at',
        'built_at',
        'build_error',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'warnings' => 'array',
            'media_ids' => 'array',
            'post_refs' => 'array',
            'position' => 'integer',
            'owner_consulted' => 'boolean',
            'published_at' => 'datetime',
            'stale_at' => 'datetime',
            'build_requested_at' => 'datetime',
            'built_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::PUBLIC_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::PUBLIC_CACHE_KEY));
    }

    public function lostPet(): BelongsTo
    {
        return $this->belongsTo(LostPet::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @param  Builder<MatchingShowcase>  $query
     * @return Builder<MatchingShowcase>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->whereNull('stale_at');
    }

    /**
     * @param  Builder<MatchingShowcase>  $query
     * @return Builder<MatchingShowcase>
     */
    public function scopeReferencingMedia(Builder $query, int $mediaId): Builder
    {
        return $query->whereJsonContains('media_ids', $mediaId);
    }

    /**
     * @param  Builder<MatchingShowcase>  $query
     * @return Builder<MatchingShowcase>
     */
    public function scopeReferencingPost(Builder $query, string $postRef): Builder
    {
        return $query->whereJsonContains('post_refs', $postRef);
    }

    public static function postRef(string $kind, int $postId): string
    {
        return "{$kind}:{$postId}";
    }

    /**
     * Staff pick a case by the pet's MMN code: "MMN 1234", "mmn-1234" or just
     * "1234". A bare number is always an MMN, never a post id.
     */
    public static function resolveLostPet(?string $input): ?LostPet
    {
        $petId = Pet::parseReference($input);

        return $petId === null ? null : Pet::query()->find($petId)?->lostPet;
    }

    /**
     * Why an MMN did not lead to a lost case, in words staff can act on.
     */
    public static function lookupProblem(?string $input): string
    {
        $petId = Pet::parseReference($input);

        if ($petId === null) {
            return "«{$input}» no es un código MMN. Escribilo como MMN 1234 o solo el número.";
        }

        $pet = Pet::query()->with(['foundPet', 'seenPet'])->find($petId);

        return match (true) {
            $pet === null => "No existe la mascota MMN {$petId}.",
            $pet->foundPet !== null => "MMN {$petId} es una mascota encontrada. La vitrina parte de un caso perdido.",
            $pet->seenPet !== null => "MMN {$petId} es un avistamiento. La vitrina parte de un caso perdido.",
            default => "MMN {$petId} no tiene una publicación de mascota perdida.",
        };
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->stale_at === null;
    }

    public function isBuilding(): bool
    {
        return $this->build_requested_at !== null
            && ($this->built_at === null || $this->built_at->lt($this->build_requested_at))
            && $this->build_error === null;
    }

    /**
     * Where the showcase stands, for the staff list.
     *
     * @return 'building'|'error'|'stale'|'published'|'ready'|'unpublishable'|'pending'
     */
    public function adminStatus(): string
    {
        return match (true) {
            $this->isBuilding() => 'building',
            $this->build_error !== null => 'error',
            $this->stale_at !== null => 'stale',
            $this->snapshot === null => 'pending',
            $this->isPublished() => 'published',
            $this->isPublishable() => 'ready',
            default => 'unpublishable',
        };
    }

    /**
     * Only a fresh snapshot with enough photo look-alikes to tell the story
     * may go on the page.
     */
    public function isPublishable(): bool
    {
        return $this->snapshot !== null
            && $this->stale_at === null
            && ! $this->isBuilding()
            && (bool) ($this->snapshot['publishable'] ?? false);
    }
}
