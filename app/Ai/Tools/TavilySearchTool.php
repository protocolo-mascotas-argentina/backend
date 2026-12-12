<?php

namespace App\Ai\Tools;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Shared Tavily web-search plumbing for agent tools (no scraping: Tavily returns
 * its own extracted content). Subclasses supply the tool's name, description and
 * argument schema, and may observe each batch of results via {@see afterSearch()}.
 */
abstract class TavilySearchTool implements Tool
{
    public function handle(Request $request): Stringable|string
    {
        $query = trim((string) ($request->all()['query'] ?? ''));

        if ($query === '') {
            return json_encode(['results' => []]);
        }

        $url = config('services.tavily.url');
        $key = config('services.tavily.key');

        if (empty($key)) {
            Log::warning(static::class.' called without a configured Tavily API key.');

            return json_encode(['results' => []]);
        }

        $includeImages = $this->includesImages();

        try {
            $payload = Http::timeout(30)
                ->retry(
                    (int) config('biz.web_search.http_max_retries', 3),
                    fn (int $attempt): int => (int) config('biz.web_search.http_retry_base_ms', 500) * (2 ** ($attempt - 1)),
                    fn (\Throwable $e): bool => $this->shouldRetry($e),
                )
                ->asJson()
                ->post($url, [
                    'api_key' => $key,
                    'query' => $query,
                    'search_depth' => 'basic',
                    'topic' => 'general',
                    'country' => 'argentina',
                    'max_results' => $this->maxResults(),
                    'include_answer' => false,
                    'include_raw_content' => false,
                    'include_images' => $includeImages,
                    'include_image_descriptions' => $includeImages,
                ])
                ->throw()
                ->json();

            $results = $this->normalize((array) ($payload['results'] ?? []));

            $this->afterSearch($query, $results, (array) ($payload['images'] ?? []));

            return json_encode(
                ['results' => $results],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            );
        } catch (\Throwable $e) {
            Log::warning(static::class.' Tavily request failed: '.$e->getMessage());

            return json_encode(['results' => []]);
        }
    }

    protected function includesImages(): bool
    {
        return (bool) config('biz.web_search.include_images', true);
    }

    protected function maxResults(): int
    {
        return (int) config('biz.web_search.max_results', 6);
    }

    /**
     * Hook for subclasses that need to keep the raw results around.
     *
     * @param  array<int, array{title: string, url: string, content: string, score: float}>  $results
     * @param  array<int, mixed>  $images
     */
    protected function afterSearch(string $query, array $results, array $images): void
    {
        //
    }

    /**
     * Retry only on transient failures: connection errors and the HTTP statuses
     * that signal rate limiting or upstream unavailability.
     */
    private function shouldRetry(\Throwable $e): bool
    {
        if ($e instanceof ConnectionException) {
            return true;
        }

        return $e instanceof RequestException
            && in_array($e->response->status(), [429, 500, 502, 503, 504], true);
    }

    /**
     * Keep only the fields the agent needs, dropping noise.
     *
     * @param  array<int, array<string, mixed>>  $results
     * @return array<int, array{title: string, url: string, content: string, score: float}>
     */
    private function normalize(array $results): array
    {
        return collect($results)
            ->map(static fn (array $r): array => [
                'title' => (string) ($r['title'] ?? ''),
                'url' => (string) ($r['url'] ?? ''),
                'content' => (string) ($r['content'] ?? ''),
                'score' => (float) ($r['score'] ?? 0),
            ])
            ->filter(static fn (array $r): bool => $r['url'] !== '')
            ->values()
            ->all();
    }
}
