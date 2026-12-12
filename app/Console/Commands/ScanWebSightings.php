<?php

namespace App\Console\Commands;

use App\Contracts\WebSearchable;
use App\Jobs\SearchWebForPetJob;
use App\Models\WebSearchSchedule;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

class ScanWebSightings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:scan-web-sightings {limit=25}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Search the public web for matches of opted-in active pet posts, per intent';

    public function handle(): int
    {
        if (! config('biz.web_search.enabled')) {
            $this->warn('Web search is disabled (biz.web_search.enabled=false).');

            return self::SUCCESS;
        }

        $limit = (int) $this->argument('limit');
        $spacingMs = max(0, (int) config('biz.web_search.dispatch_spacing_ms', 2000));

        $dispatched = WebSearchSchedule::query()
            ->where('enabled', true)
            ->orderBy('last_run_at')
            ->with('post')
            ->get()
            ->filter(fn (WebSearchSchedule $schedule): bool => $this->isDispatchable($schedule))
            ->take($limit)
            ->values()
            ->each(function (WebSearchSchedule $schedule, int $index) use ($spacingMs): void {
                $post = $schedule->post;

                if (! $post instanceof WebSearchable) {
                    return;
                }

                SearchWebForPetJob::dispatch($post, $schedule->intent)
                    ->onQueue('web-search')
                    ->delay(now()->addMilliseconds($index * $spacingMs));
            })
            ->count();

        $this->info("Dispatched {$dispatched} web search job(s) to `web-search` queue.");

        return self::SUCCESS;
    }

    private function isDispatchable(WebSearchSchedule $schedule): bool
    {
        $post = $schedule->post;

        if (! $post instanceof WebSearchable) {
            return false;
        }

        if ($this->postStatus($post) !== PostStatus::ACTIVE->value) {
            return false;
        }

        if (! in_array($schedule->intent, $post->webSearchIntents(), true)) {
            return false;
        }

        return $schedule->isDue();
    }

    private function postStatus(WebSearchable $post): ?string
    {
        $status = $post->status ?? null;

        return $status instanceof PostStatus ? $status->value : $status;
    }
}
