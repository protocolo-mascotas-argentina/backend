<?php

namespace App\Jobs;

use App\Models\SocialGroupSearch;
use App\Services\SocialGroups\DiscoverSocialGroups;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Runs one {@see SocialGroupSearch} in the background: the AI pass is slow and
 * costs money, so the operator gets an immediate response and watches the run
 * record instead of holding the request open.
 */
class DiscoverSocialGroupsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public SocialGroupSearch $search) {}

    public function handle(DiscoverSocialGroups $discoverer): void
    {
        $this->search->markRunning();

        try {
            $found = $discoverer->handle(
                $this->search->scope(),
                $this->search->triggerer,
                $this->search,
            );
        } catch (\Throwable $e) {
            Log::warning('Social group discovery failed: '.$e->getMessage());

            $this->search->markFailed($e->getMessage());

            return;
        }

        $this->search->markCompleted($found->count());
    }

    public function failed(\Throwable $exception): void
    {
        $this->search->markFailed($exception->getMessage());
    }
}
