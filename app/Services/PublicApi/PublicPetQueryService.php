<?php

namespace App\Services\PublicApi;

use App\Contracts\PetPost;
use App\Enums\PetPostKind;
use App\Models\Location;
use App\Models\Pet;
use App\Services\Media\MediaGate;
use App\Services\QuickSearch\PiiRedactor;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Single source of truth for public, AI-facing pet data.
 *
 * Enforces the privacy boundary (only ACTIVE + REUNITED, contact never
 * exposed whatever the post's privacy level, also hidden inside free text,
 * coordinates fuzzed, animal photos only) so every consumer — the JSON API
 * and the MCP server — inherits the same guarantees.
 */
class PublicPetQueryService
{
    /** @var array<int, string> */
    private const ALLOWED_STATUSES = [
        'A', // PostStatus::ACTIVE
        'R', // PostStatus::REUNITED
    ];

    /**
     * Read by agents next to every photo. Chat assistants tend to fetch their
     * own picture by name, and another animal's photo can send a family the
     * wrong way.
     */
    public const PHOTO_USAGE = 'Show only this exact image for this pet; if you cannot display it, link it. Never search the web or generate an image for this pet: a different animal\'s photo can mislead the family.';

    /**
     * What each post type holds and when an agent should read it, said from
     * the side of its user: the list someone needs is the opposite of what
     * happened to them.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        'lost' => 'Posts of pets their family is looking for. Read these when your user (the human you are chatting with) found or saw a loose pet and wants to know who is looking for it.',
        'found' => 'Posts of pets someone found and is keeping until the family turns up. Read these when your user lost their pet.',
        'seen' => 'Posts of pets someone saw loose but did not keep. Read these when your user lost their pet, to learn where it was seen.',
    ];

    public const NO_PHOTO_USAGE = 'There is no public photo of this animal. Show no image; never search the web or generate one: a different animal\'s photo can mislead the family.';

    private const PER_PAGE_DEFAULT = 20;

    private const PER_PAGE_MAX = 50;

    /**
     * Coordinate fuzzing precision. 2 decimals ≈ 1.1km grid at Argentina's latitudes.
     */
    private const GEO_FUZZ_DECIMALS = 2;

    public function __construct(
        private PiiRedactor $redactor,
        private MediaGate $gate,
    ) {}

    /**
     * Paginate public posts across the requested post types.
     *
     * @param  array{type?:string,species?:string,province?:string,city?:string,gender?:string,date_from?:string,date_to?:string,lat?:float,lng?:float,radius_km?:float,page?:int,per_page?:int}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($filters['per_page'] ?? null);
        $page = max(1, (int) ($filters['page'] ?? 1));

        $types = isset($filters['type'])
            ? [$filters['type']]
            : PetPostKind::values();

        $posts = collect();

        foreach ($types as $type) {
            $posts = $posts->concat($this->postsForType($type, $filters));
        }

        $sorted = $posts
            ->sortByDesc(fn (Model $post): int => $this->eventDate($post)->getTimestamp())
            ->values();

        $items = $sorted->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $sorted->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }

    /**
     * Resolve a single public post by its Pet, or null if not publicly visible.
     */
    public function findByPet(Pet $pet): ?Model
    {
        $pet->loadMissing(['lostPet', 'foundPet', 'seenPet']);

        $post = $pet->getPostModel();

        if ($post === null || ! $this->isPublic($post)) {
            return null;
        }

        $post->loadMissing(['petable.tags', 'location']);

        return $post;
    }

    /**
     * @return Collection<int, Model>
     */
    private function postsForType(string $type, array $filters): Collection
    {
        $kind = PetPostKind::tryFrom($type);

        if ($kind === null) {
            return collect();
        }

        $model = $kind->modelClass();

        /** @var Builder $query */
        $query = $model::query()
            ->whereIn('status', self::ALLOWED_STATUSES)
            ->with(['petable.tags', 'petable.media', 'location'])
            ->whereHas('location')
            ->whereHas('petable');

        $this->applySpecies($query, $filters['species'] ?? null);
        $this->applyGender($query, $filters['gender'] ?? null);
        $this->applyLocationText($query, $filters['province'] ?? null, $filters['city'] ?? null);
        $this->applyDateRange($query, $kind->dateColumn(), $filters);
        $this->applyGeofence($query, $filters);

        return $query->get();
    }

    private function applySpecies(Builder $query, ?string $species): void
    {
        if ($species === null) {
            return;
        }

        $enum = match ($species) {
            'dog' => Species::DOG->value,
            'cat' => Species::CAT->value,
            default => null,
        };

        if ($enum === null) {
            return;
        }

        $query->whereHas('petable', function (Builder $petQuery) use ($enum): void {
            $petQuery->where('species', $enum);
        });
    }

    private function applyGender(Builder $query, ?string $gender): void
    {
        if ($gender === null) {
            return;
        }

        $query->whereHas('petable', function (Builder $petQuery) use ($gender): void {
            $petQuery->where('gender', strtoupper($gender));
        });
    }

    private function applyLocationText(Builder $query, ?string $province, ?string $city): void
    {
        if ($province !== null) {
            $query->whereHas('location', function (Builder $loc) use ($province): void {
                $loc->where('state', 'like', '%'.$province.'%');
            });
        }

        if ($city !== null) {
            $query->whereHas('location', function (Builder $loc) use ($city): void {
                $loc->where('city', 'like', '%'.$city.'%');
            });
        }
    }

    private function applyDateRange(Builder $query, string $dateColumn, array $filters): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate($dateColumn, '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate($dateColumn, '<=', $filters['date_to']);
        }
    }

    private function applyGeofence(Builder $query, array $filters): void
    {
        if (! isset($filters['lat'], $filters['lng'], $filters['radius_km'])) {
            return;
        }

        $lat = (float) $filters['lat'];
        $lng = (float) $filters['lng'];
        $radius = (float) $filters['radius_km'];

        $query->whereHas('location', function (Builder $loc) use ($lat, $lng, $radius): void {
            /** @var Builder<Location> $loc */
            $loc->geofence($lat, $lng, 0, $radius);
        });
    }

    /**
     * Whether a post may be exposed to external AI / integrations.
     */
    public function isPublicPost(Model $post): bool
    {
        return $this->isPublic($post);
    }

    private function isPublic(Model $post): bool
    {
        return in_array($post->getAttribute('status'), self::ALLOWED_STATUSES, true);
    }

    private function eventDate(Model $post): \DateTimeInterface
    {
        $occurredAt = $post instanceof PetPost ? $post->occurredAt() : null;

        return $occurredAt ?? $post->getAttribute('created_at');
    }

    private function typeForPost(Model $post): string
    {
        return $post instanceof PetPost
            ? $post->kind()->value
            : PetPostKind::Lost->value;
    }

    private function resolvePerPage(?int $requested): int
    {
        if ($requested === null || $requested < 1) {
            return self::PER_PAGE_DEFAULT;
        }

        return min($requested, self::PER_PAGE_MAX);
    }

    /**
     * Fuzz a coordinate to a ~1km grid so exact finder/owner locations are never exposed.
     */
    public static function fuzzCoordinate(?float $coordinate): ?float
    {
        if ($coordinate === null) {
            return null;
        }

        return round($coordinate, self::GEO_FUZZ_DECIMALS);
    }

    /**
     * Free text from a post with every way to reach someone hidden. The API and
     * MCP promise no contact details, and families paste phones into anything.
     */
    public function publicText(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return $text;
        }

        return $this->redactor->hideContact($text);
    }

    /**
     * The post's picture as the outside world may see it: a public shot of the
     * animal (never a poster or a family photo), or the legacy upload for posts
     * that predate the media library.
     *
     * @return array{thumbnail: ?string, full: ?string}
     */
    public function photoOf(Model $post): array
    {
        $pet = $post->getAttribute('petable');
        $none = ['thumbnail' => null, 'full' => null];

        if (! $pet instanceof Pet || $pet->hasInvalidPhoto()) {
            return $none;
        }

        $shot = $pet->publicPetShots()->first();

        if ($shot !== null) {
            return [
                'thumbnail' => $this->gate->url($shot, 'thumb'),
                'full' => $this->gate->url($shot, 'optimized'),
            ];
        }

        if ($pet->allPhotos()->isNotEmpty() || ! $post instanceof PetPost) {
            return $none;
        }

        return ['thumbnail' => $post->getThumbnailURL(), 'full' => $post->getPictureURL()];
    }

    /**
     * The thumbnail's bytes, for clients that render images a tool returns
     * (MCP) rather than fetching a URL. Only a generated thumbnail of a public
     * shot: legacy uploads and originals are skipped.
     */
    public function thumbnailBytes(Model $post): ?string
    {
        $pet = $post->getAttribute('petable');

        if (! $pet instanceof Pet || $pet->hasInvalidPhoto()) {
            return null;
        }

        $shot = $pet->publicPetShots()->first();

        if ($shot === null || ! $shot->hasGeneratedConversion('thumb')) {
            return null;
        }

        return Storage::disk($shot->conversions_disk ?: $shot->disk)->get($shot->getPathRelativeToRoot('thumb'));
    }

    public function typeOf(Model $post): string
    {
        return $this->typeForPost($post);
    }

    public function eventDateOf(Model $post): \DateTimeInterface
    {
        return $this->eventDate($post);
    }
}
