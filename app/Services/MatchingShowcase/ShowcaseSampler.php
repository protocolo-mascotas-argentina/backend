<?php

namespace App\Services\MatchingShowcase;

use Illuminate\Support\Collection;

/**
 * Picks how many thumbnails each group of the cloud gets, and in which order,
 * so the drawing is a faithful miniature of the real counts and the same case
 * always rebuilds the same picture.
 */
class ShowcaseSampler
{
    /**
     * Largest-remainder allocation of `slots` across buckets, proportional to
     * their size; every non-empty bucket gets at least one slot while slots
     * last, and no bucket gets more than it holds.
     *
     * @param  array<string, int>  $sizes
     * @return array<string, int>
     */
    public static function quotas(array $sizes, int $slots): array
    {
        $sizes = array_filter($sizes, fn (int $size): bool => $size > 0);
        $total = array_sum($sizes);

        if ($total === 0 || $slots <= 0) {
            return array_map(fn (): int => 0, $sizes);
        }

        if ($total <= $slots) {
            return $sizes;
        }

        $quotas = [];
        $remainders = [];

        foreach ($sizes as $bucket => $size) {
            $exact = $size * $slots / $total;
            $quotas[$bucket] = max(1, (int) floor($exact));
            $remainders[$bucket] = $exact - floor($exact);
        }

        arsort($remainders);

        while (array_sum($quotas) < $slots) {
            $progress = false;

            foreach (array_keys($remainders) as $bucket) {
                if (array_sum($quotas) >= $slots) {
                    break;
                }

                if ($quotas[$bucket] < $sizes[$bucket]) {
                    $quotas[$bucket]++;
                    $progress = true;
                }
            }

            if (! $progress) {
                break;
            }
        }

        while (array_sum($quotas) > $slots) {
            $largest = array_search(max($quotas), $quotas, true);
            $quotas[$largest]--;
        }

        return $quotas;
    }

    /**
     * A shuffle that is the same on every build: items ordered by a hash of
     * their key.
     *
     * @template T
     *
     * @param  Collection<int, T>  $items
     * @param  callable(T): string  $key
     * @return Collection<int, T>
     */
    public static function stableOrder(Collection $items, callable $key): Collection
    {
        return $items->sortBy(fn ($item): int => crc32($key($item)))->values();
    }
}
