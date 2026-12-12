<?php

namespace App\Services\Sponsors;

use Illuminate\Support\Facades\Cache;

/**
 * Candidate lists are cached per zone and placement. Because the cached value
 * is only a list of contract ids, and the selector re-checks status and dates
 * on every request, a stale entry can never serve expired inventory.
 */
class SponsorCache
{
    private const INDEX_KEY = 'candidate-index';

    public function __construct(private ZoneResolver $zoneResolver) {}

    /**
     * @param  callable(): array<int, int>  $callback
     * @return array<int, int>
     */
    public function candidates(int $zoneId, string $placementCode, callable $callback): array
    {
        $key = $this->candidateKey($zoneId, $placementCode);

        $this->rememberKey($key);

        return Cache::remember($key, now()->addSeconds($this->ttl()), $callback);
    }

    /**
     * Drops every cached candidate list. Sponsorship data changes rarely and a
     * contract can span many zones, so a scoped invalidation would need to be
     * exhaustive to be safe. Flushing the small sponsorship namespace is both
     * simpler and impossible to get wrong.
     */
    public function flush(): void
    {
        foreach (Cache::get($this->indexKey(), []) as $key) {
            Cache::forget($key);
        }

        Cache::forget($this->indexKey());

        $this->zoneResolver->forget();
    }

    private function rememberKey(string $key): void
    {
        $keys = (array) Cache::get($this->indexKey(), []);

        if (in_array($key, $keys, true)) {
            return;
        }

        $keys[] = $key;

        Cache::put($this->indexKey(), $keys, now()->addSeconds($this->ttl() * 10));
    }

    private function candidateKey(int $zoneId, string $placementCode): string
    {
        return $this->prefix().":candidates:{$zoneId}:{$placementCode}";
    }

    private function indexKey(): string
    {
        return $this->prefix().':'.self::INDEX_KEY;
    }

    private function prefix(): string
    {
        return (string) config('sponsors.cache.prefix', 'sponsors');
    }

    private function ttl(): int
    {
        return (int) config('sponsors.cache.ttl', 600);
    }
}
