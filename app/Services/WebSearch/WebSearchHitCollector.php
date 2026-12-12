<?php

namespace App\Services\WebSearch;

use App\Ai\Tools\WebPetSearchTool;

/**
 * Request/job-scoped sink that captures the raw Tavily output produced during a
 * single web-search run. The {@see WebPetSearchTool} pushes every
 * query's results and images here as the agent runs its (possibly multiple) tool
 * calls, and {@see FindPetOnWebService} drains it afterwards to persist the full
 * picture of what the search surfaced — not just the LLM-vetted candidates.
 */
class WebSearchHitCollector
{
    /**
     * @var array<int, array{query: string, title: string, url: string, content: string, score: float}>
     */
    private array $hits = [];

    /**
     * @var array<int, array{query: string, url: string, description: ?string}>
     */
    private array $images = [];

    /**
     * @param  array<int, array<string, mixed>>  $results  Normalized Tavily results.
     * @param  array<int, mixed>  $images  Tavily images (strings or {url, description}).
     */
    public function add(string $query, array $results, array $images): void
    {
        foreach ($results as $result) {
            $url = trim((string) ($result['url'] ?? ''));

            if ($url === '') {
                continue;
            }

            $this->hits[] = [
                'query' => $query,
                'title' => (string) ($result['title'] ?? ''),
                'url' => $url,
                'content' => (string) ($result['content'] ?? ''),
                'score' => (float) ($result['score'] ?? 0),
            ];
        }

        foreach ($images as $image) {
            $url = is_array($image)
                ? trim((string) ($image['url'] ?? ''))
                : trim((string) $image);

            if ($url === '') {
                continue;
            }

            $this->images[] = [
                'query' => $query,
                'url' => $url,
                'description' => is_array($image) && isset($image['description'])
                    ? trim((string) $image['description']) ?: null
                    : null,
            ];
        }
    }

    /**
     * @return array<int, array{query: string, title: string, url: string, content: string, score: float}>
     */
    public function hits(): array
    {
        return $this->hits;
    }

    /**
     * @return array<int, array{query: string, url: string, description: ?string}>
     */
    public function images(): array
    {
        return $this->images;
    }

    public function flush(): void
    {
        $this->hits = [];
        $this->images = [];
    }
}
