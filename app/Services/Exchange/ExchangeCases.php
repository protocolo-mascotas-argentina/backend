<?php

namespace App\Services\Exchange;

use App\Models\ExchangeChange;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Process\Geo\BoundingBox;
use App\Services\Process\Geo\DistanceCalc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Reads what partners may see, always through the changes feed: a case is
 * shared while its latest event is an upsert inside the window.
 */
class ExchangeCases
{
    public function __construct(
        private MeidamDocumentBuilder $builder,
        private DistanceCalc $distance,
    ) {}

    public function windowStart(): Carbon
    {
        return now()->subDays((int) config('biz.exchange.window_days'));
    }

    /**
     * The feed row behind an origin id, whatever its event.
     */
    public function change(string $originId): ?ExchangeChange
    {
        return Pet::isReference($originId)
            ? ExchangeChange::query()->where('origin_id', $originId)->latest('id')->first()
            : null;
    }

    public function isShared(?ExchangeChange $change): bool
    {
        return $change?->event === ExchangeChange::UPSERT && $change->occurred_at->gte($this->windowStart());
    }

    /**
     * The shared post behind a feed row, with what building its document needs.
     */
    public function post(ExchangeChange $change): LostPet|FoundPet|SeenPet|null
    {
        $post = $change->post;

        if (! ($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet) || ! $post->isSharedWithPartners()) {
            return null;
        }

        return $post->loadMissing(['petable', 'location']);
    }

    /**
     * Shared cases, most recently changed first.
     *
     * @param  array{type?: string, species?: string, state?: string, lat?: float, lng?: float, radius_km?: float, ids?: list<string>}  $filters
     * @return array{documents: list<array<string, mixed>>, next: ?int}
     */
    public function list(array $filters, int $limit, ?int $before): array
    {
        $rows = ExchangeChange::query()
            ->where('event', ExchangeChange::UPSERT)
            ->where('occurred_at', '>=', $this->windowStart())
            ->when($before, fn (Builder $query) => $query->where('id', '<', $before))
            ->when(isset($filters['ids']), fn (Builder $query) => $query->whereIn('origin_id', $filters['ids']), fn (Builder $query) => $this->filter($query, $filters))
            ->with('post')
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get();

        $next = $rows->count() > $limit ? $rows->slice($limit - 1, 1)->first()->id : null;

        $documents = $rows->take($limit)
            ->filter(fn (ExchangeChange $change): bool => $this->withinRadius($change, $filters))
            ->map(fn (ExchangeChange $change): ?array => ($post = $this->post($change)) ? $this->builder->build($post) : null)
            ->filter()
            ->values()
            ->all();

        return ['documents' => $documents, 'next' => $next];
    }

    /**
     * Events after the cursor, oldest first. Without a cursor, from the start
     * of the window.
     *
     * @return Collection<int, ExchangeChange>
     */
    public function changes(?int $after, int $limit): Collection
    {
        return ExchangeChange::query()
            ->when($after !== null, fn (Builder $query) => $query->where('id', '>', $after), fn (Builder $query) => $query->where('occurred_at', '>=', $this->windowStart()))
            ->with('post')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function encodeCursor(int $id): string
    {
        return rtrim(strtr(base64_encode(json_encode(['id' => $id])), '+/', '-_'), '=');
    }

    /**
     * @throws InvalidArgumentException when the cursor is not one we issued
     */
    public function decodeCursor(?string $cursor): ?int
    {
        if ($cursor === null || $cursor === '') {
            return null;
        }

        $decoded = json_decode((string) base64_decode(strtr($cursor, '-_', '+/'), true), true);

        if (! is_array($decoded) || ! is_int($decoded['id'] ?? null) || $decoded['id'] < 0) {
            throw new InvalidArgumentException('Invalid MEIDAM-AR cursor.');
        }

        return $decoded['id'];
    }

    /**
     * @param  Builder<ExchangeChange>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<ExchangeChange>
     */
    private function filter(Builder $query, array $filters): Builder
    {
        $query
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('kind', $type))
            ->when($filters['species'] ?? null, fn (Builder $query, string $species) => $query->where('species', $species))
            ->when($filters['state'] ?? null, fn (Builder $query, string $state) => $query->where('state', $state));

        if (isset($filters['radius_km'])) {
            $box = BoundingBox::around($filters['lat'], $filters['lng'], $filters['radius_km']);

            $query->whereBetween('lat', [$box->latitude - $box->latitudeDelta, $box->latitude + $box->latitudeDelta])
                ->whereBetween('lng', [$box->longitude - $box->longitudeDelta, $box->longitude + $box->longitudeDelta]);
        }

        return $query;
    }

    /**
     * The bounding box is a square; this trims its corners.
     *
     * @param  array<string, mixed>  $filters
     */
    private function withinRadius(ExchangeChange $change, array $filters): bool
    {
        if (! isset($filters['radius_km']) || isset($filters['ids'])) {
            return true;
        }

        return $this->distance->calculate($filters['lat'], $filters['lng'], $change->lat, $change->lng) <= $filters['radius_km'];
    }
}
