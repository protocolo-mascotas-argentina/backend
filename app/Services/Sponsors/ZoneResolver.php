<?php

namespace App\Services\Sponsors;

use App\Models\Location;
use App\Models\Zone;
use Illuminate\Support\Facades\Cache;

/**
 * Turns the free-text location a report already resolved into a canonical zone.
 *
 * The most specific existing zone wins: neighbourhood, then city, then
 * province. Nothing is geocoded here and the visitor's ip is never inspected —
 * a page with no canonical zone simply has no sponsor.
 */
class ZoneResolver
{
    private const CACHE_KEY = 'zone-slug-map';

    public function resolveForLocation(?Location $location): ?Zone
    {
        if ($location === null) {
            return null;
        }

        $map = $this->slugMap();

        foreach ($this->candidateSlugs($location) as $slug) {
            if (isset($map[$slug])) {
                return Zone::find($map[$slug]);
            }
        }

        return null;
    }

    /**
     * Free-text fields from most to least specific.
     *
     * @return array<int, string>
     */
    public function candidateSlugs(Location $location): array
    {
        $slugs = [
            Zone::normalizeSlug($location->zone),
            Zone::normalizeSlug($location->city),
            Zone::normalizeSlug($location->state),
        ];

        return array_values(array_unique(array_filter($slugs)));
    }

    /**
     * True when the location resolves to exactly this zone. Used by zone pages
     * so a neighbourhood report is not listed under its parent city once the
     * neighbourhood has its own zone.
     */
    public function locationBelongsTo(?Location $location, Zone $zone): bool
    {
        return $this->resolveForLocation($location)?->id === $zone->id;
    }

    /**
     * @return array<string, int>
     */
    public function slugMap(): array
    {
        return Cache::remember(
            $this->cacheKey(),
            now()->addSeconds((int) config('sponsors.cache.ttl', 600)),
            fn (): array => Zone::query()
                ->active()
                ->pluck('id', 'slug')
                ->map(fn ($id): int => (int) $id)
                ->all()
        );
    }

    public function forget(): void
    {
        Cache::forget($this->cacheKey());
    }

    private function cacheKey(): string
    {
        return config('sponsors.cache.prefix', 'sponsors').':'.self::CACHE_KEY;
    }
}
