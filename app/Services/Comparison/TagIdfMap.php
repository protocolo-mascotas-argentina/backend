<?php

namespace App\Services\Comparison;

use App\Models\Pet;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * How much a tag is worth as evidence, by how rare it is.
 *
 * Two pets both tagged "manso" tells us close to nothing, because half the
 * catalogue is tagged "manso". Two pets both tagged "barbilla-blanca" is a
 * strong hint that they are the same animal. This is the usual inverse document
 * frequency, rescaled so every weight lands in (0, 1].
 */
class TagIdfMap
{
    private const CACHE_KEY = 'comparison.tag-idf';

    private const CACHE_TTL_SECONDS = 86400;

    /**
     * @var array<int, float>|null
     */
    private ?array $weights = null;

    /**
     * The weight of a single tag. Tags nobody has used yet are treated as rare,
     * which is what they are.
     */
    public function for(int $tagId): float
    {
        return $this->all()[$tagId] ?? 1.0;
    }

    /**
     * @return array<int, float>
     */
    public function all(): array
    {
        return $this->weights ??= Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->compute()
        );
    }

    /**
     * Drop the cached weights. Called whenever the tags on a pet change, so the
     * next comparison run scores against what the catalogue actually looks like.
     */
    public function flush(): void
    {
        $this->weights = null;

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<int, float>
     */
    private function compute(): array
    {
        $totalPets = Pet::query()->count();

        if ($totalPets < 1) {
            return [];
        }

        $scale = log(1 + $totalPets);

        return DB::table('tags')
            ->leftJoin('taggables', function (JoinClause $join): void {
                $join->on('tags.id', '=', 'taggables.tag_id')
                    ->where('taggable_type', Pet::class);
            })
            ->selectRaw('tags.id, COUNT(taggables.taggable_id) as usage_count')
            ->groupBy('tags.id')
            ->pluck('usage_count', 'id')
            ->map(fn (mixed $usageCount): float => log(1 + $totalPets / (1 + (int) $usageCount)) / $scale)
            ->all();
    }
}
