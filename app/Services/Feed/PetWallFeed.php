<?php

namespace App\Services\Feed;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Velitas\Velitas;
use App\Utils\Enums\PostStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Cross-source wall of the newest lost, found and seen posts.
 *
 * Each source keeps its own (created_at, id) pointer so the merged stream stays
 * strictly ordered by recency without offset pagination drifting as new posts
 * come in.
 *
 * Velitas don't reorder anything here: lighting one bumps the post, and the
 * tile only shows how many are burning.
 */
class PetWallFeed
{
    public const PER_PAGE = 30;

    /** Most sightings the "recently seen" strip shows. */
    public const RECENT_SIGHTINGS_LIMIT = 12;

    /** A sighting is recent from its seen date through this many days after. */
    public const RECENT_SIGHTINGS_DAYS = 3;

    public function __construct(private Velitas $velitas) {}

    /** @var array<int, string> */
    private const KINDS = ['lost', 'found', 'seen'];

    /**
     * @param  array<string, array{ts:int,id:int}>|null  $cursor
     * @param  array<int, int>  $excludeSeenIds  Sightings already shown elsewhere on the page.
     * @return array{0: Collection, 1: ?array<string, array{ts:int,id:int}>}
     */
    public function chunk(?array $cursor, int $perPage = self::PER_PAGE, ?WallFilters $filters = null, array $excludeSeenIds = []): array
    {
        $filters ??= WallFilters::none();
        $merged = collect();

        foreach (self::KINDS as $kind) {
            $query = $this->buildQuery($kind, $cursor[$kind] ?? null, $perPage);
            $filters->apply($query);

            if ($kind === 'seen' && $excludeSeenIds !== []) {
                $query->whereNotIn('id', $excludeSeenIds);
            }

            $posts = $query
                ->get()
                ->each(fn ($post) => $post->setAttribute('_kind', $kind));

            $merged = $merged->concat($posts);
        }

        $merged = $merged
            ->sortByDesc(fn ($post) => [$post->bumpedAt()?->getTimestamp() ?? 0, $post->id])
            ->values();

        $hasMore = $merged->count() > $perPage;
        $chunk = $merged->take($perPage)->values();

        $this->attachVelitas($chunk);

        if (! $hasMore || $chunk->isEmpty()) {
            return [$chunk, null];
        }

        return [$chunk, $this->buildNextCursor($chunk, $cursor)];
    }

    /**
     * Active sightings seen today or in the previous days, newest sighting
     * first, for the strip above the wall. Dates are Argentine calendar days.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, SeenPet>
     */
    public function recentSightings(?WallFilters $filters = null): Collection
    {
        $since = CarbonImmutable::now(config('app.timezone'))
            ->startOfDay()
            ->subDays(self::RECENT_SIGHTINGS_DAYS);

        $query = SeenPet::query()
            ->with(['petable.media', 'location'])
            ->where('status', PostStatus::ACTIVE->value)
            ->where('seen_at', '>=', $since)
            ->orderByDesc('seen_at')
            ->orderByDesc('bumped_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_SIGHTINGS_LIMIT);

        ($filters ?? WallFilters::none())->apply($query);

        $sightings = $query->get()->each(fn ($post) => $post->setAttribute('_kind', 'seen'));

        $this->attachVelitas($sightings);

        return $sightings;
    }

    /**
     * Flags each post with the velitas burning for it, the family's and the
     * network's (phones passing it hand to hand), in one query per kind,
     * so the tiles never ask one by one.
     */
    private function attachVelitas(Collection $posts): void
    {
        $counts = $this->velitas->litCounts($posts);
        $network = $this->velitas->networkLitCounts($posts);

        if ($counts === [] && $network === []) {
            return;
        }

        $posts->each(fn ($post) => $post
            ->setAttribute('_velitas', $counts[Velitas::key($post)] ?? 0)
            ->setAttribute('_network', $network[Velitas::key($post)] ?? 0));
    }

    /**
     * Active-post totals per kind, for the wall header. Cached so the landing
     * never pays for three counts on every hit.
     *
     * @return array{lost:int, found:int, seen:int, total:int}
     */
    public function activeCounts(): array
    {
        /** @var array{lost:int, found:int, seen:int, total:int} */
        return Cache::remember('pet-wall.active-counts', now()->addMinutes(10), function (): array {
            $counts = [
                'lost' => LostPet::query()->where('status', PostStatus::ACTIVE->value)->count(),
                'found' => FoundPet::query()->where('status', PostStatus::ACTIVE->value)->count(),
                'seen' => SeenPet::query()->where('status', PostStatus::ACTIVE->value)->count(),
            ];

            $counts['total'] = array_sum($counts);

            return $counts;
        });
    }

    /**
     * @param  array<string, array{ts:int,id:int}>  $cursor
     */
    public function encodeCursor(array $cursor): string
    {
        return rtrim(strtr(base64_encode(json_encode($cursor)), '+/', '-_'), '=');
    }

    /**
     * @return array<string, array{ts:int,id:int}>|null
     */
    public function decodeCursor(string $cursor): ?array
    {
        if ($cursor === '') {
            return null;
        }

        $decoded = base64_decode(strtr($cursor, '-_', '+/'), true);
        if ($decoded === false) {
            return null;
        }

        $data = json_decode($decoded, true);
        if (! is_array($data)) {
            return null;
        }

        $clean = [];
        foreach (self::KINDS as $kind) {
            if (isset($data[$kind]['ts'], $data[$kind]['id'])) {
                $clean[$kind] = [
                    'ts' => (int) $data[$kind]['ts'],
                    'id' => (int) $data[$kind]['id'],
                ];
            }
        }

        return $clean ?: null;
    }

    /**
     * @return Builder<LostPet>|Builder<FoundPet>|Builder<SeenPet>
     */
    private function baseQuery(string $kind): Builder
    {
        $modelClass = match ($kind) {
            'found' => FoundPet::class,
            'seen' => SeenPet::class,
            default => LostPet::class,
        };

        return $modelClass::query()
            ->with(['petable.media', 'location'])
            ->whereIn('status', [PostStatus::ACTIVE->value]);
    }

    /**
     * @param  array{ts:int,id:int}|null  $sourceCursor
     */
    private function buildQuery(string $kind, ?array $sourceCursor, int $perPage): Builder
    {
        $query = $this->baseQuery($kind)
            ->latestBumped()
            ->limit($perPage + 1);

        if ($sourceCursor) {
            $cursorDate = CarbonImmutable::createFromTimestamp($sourceCursor['ts'], config('app.timezone'));
            $cursorId = (int) $sourceCursor['id'];

            $query->where(function ($where) use ($cursorDate, $cursorId) {
                $where->where('bumped_at', '<', $cursorDate)
                    ->orWhere(function ($tie) use ($cursorDate, $cursorId) {
                        $tie->where('bumped_at', '=', $cursorDate)
                            ->where('id', '<', $cursorId);
                    });
            });
        }

        return $query;
    }

    /**
     * @param  array<string, array{ts:int,id:int}>|null  $cursor
     * @return array<string, array{ts:int,id:int}>
     */
    private function buildNextCursor(Collection $chunk, ?array $cursor): array
    {
        $nextCursor = [];

        foreach (self::KINDS as $kind) {
            $lastShown = $chunk
                ->filter(fn ($post) => $post->getAttribute('_kind') === $kind)
                ->last();

            if ($lastShown) {
                $nextCursor[$kind] = [
                    'ts' => (int) ($lastShown->bumpedAt()?->getTimestamp() ?? 0),
                    'id' => (int) $lastShown->id,
                ];
            } elseif (! empty($cursor[$kind])) {
                $nextCursor[$kind] = $cursor[$kind];
            }
        }

        return $nextCursor;
    }
}
