<?php

namespace App\Services\Press;

use Illuminate\Support\Collection;

class PressCoverage
{
    /**
     * @return Collection<int, PressArticle>
     */
    public function articles(): Collection
    {
        $utm = config('press.utm', []);

        return collect(config('press.articles', []))
            ->map(fn (array $attributes): PressArticle => PressArticle::fromArray($attributes, $utm))
            ->sortByDesc(fn (PressArticle $article): int => $article->publishedAt->getTimestamp())
            ->values();
    }

    public function featured(): ?PressArticle
    {
        return $this->featuredArticles(1)->first();
    }

    /**
     * @return Collection<int, PressArticle>
     */
    public function featuredArticles(int $limit): Collection
    {
        $cutoff = now()->subDays((int) config('press.pill_max_age_days', 20));

        return $this->articles()
            ->filter(fn (PressArticle $article): bool => $article->featured && $article->publishedAt->greaterThan($cutoff))
            ->take($limit)
            ->values();
    }
}
