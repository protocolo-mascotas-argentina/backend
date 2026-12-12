<?php

namespace App\Jobs;

use App\Contracts\WebSearchable;
use App\Enums\WebSearchIntent;
use App\Models\WebSearchRun;
use App\Services\WebSearch\FindPetOnWebService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;

/**
 * Searches the public web for candidate matches of a single pet post under one
 * {@see WebSearchIntent}. Records a {@see WebSearchRun} so admins can monitor
 * executions and stamps the schedule so the scanner throttles re-runs.
 *
 * When the AI provider rate-limits us, the job releases itself with exponential
 * backoff (up to {@see self::$tries} attempts). If it still can't complete, the
 * run is marked failed and the scheduler will retry it on its next due cycle.
 */
class SearchWebForPetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout = 300;

    public function __construct(
        public WebSearchable $post,
        public WebSearchIntent $intent,
        public string $source = 'scheduled',
        public ?int $triggeredBy = null,
    ) {
        $this->tries = max(1, (int) config('biz.web_search.max_retries', 5));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping('web-search-'.class_basename($this->post).'-'.$this->post->getKey().'-'.$this->intent->value)];
    }

    /**
     * Exponential backoff (in seconds) between rate-limited retries, capped.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        $base = max(1, (int) config('biz.web_search.retry_base_delay', 15));
        $max = max($base, (int) config('biz.web_search.retry_max_delay', 300));

        $delays = [];
        for ($attempt = 0; $attempt < max(1, $this->tries - 1); $attempt++) {
            $delays[] = min($max, (int) ($base * (3 ** $attempt)));
        }

        return $delays;
    }

    public function handle(FindPetOnWebService $service): void
    {
        $run = WebSearchRun::start($this->post, $this->intent, $this->source, $this->triggeredBy);

        try {
            $candidates = $service->run($this->post, $this->intent, $run);
            $run->markCompleted($candidates->count());
            $this->post->markWebSearched($this->intent);
        } catch (RateLimitedException|ProviderOverloadedException $e) {
            if ($this->attempts() < $this->tries) {
                $run->delete();

                throw $e;
            }

            Log::warning('Web search gave up after rate limiting for '.$this->describe().': '.$e->getMessage());
            $run->markFailed('Rate limited: '.$e->getMessage());
            $this->post->markWebSearched($this->intent);
        } catch (\Throwable $e) {
            Log::warning('Web search failed for '.$this->describe().': '.$e->getMessage());
            $run->markFailed($e->getMessage());
            $this->post->markWebSearched($this->intent);
        }
    }

    private function describe(): string
    {
        return class_basename($this->post).' #'.$this->post->getKey().' ('.$this->intent->value.')';
    }
}
