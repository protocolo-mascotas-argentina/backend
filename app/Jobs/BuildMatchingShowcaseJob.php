<?php

namespace App\Jobs;

use App\Actions\BuildMatchingShowcase;
use App\Models\MatchingShowcase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Builds a showcase off the request: scoring the candidates' photos can take a
 * while, so it rides the photo similarity queue.
 */
class BuildMatchingShowcaseJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public MatchingShowcase $showcase)
    {
        $this->onQueue((string) config('biz.photo_similarity.queue'));
    }

    public function uniqueId(): string
    {
        return (string) $this->showcase->id;
    }

    public function handle(BuildMatchingShowcase $build): void
    {
        $build->execute($this->showcase);
    }

    public function failed(Throwable $e): void
    {
        $this->showcase->update(['build_error' => $e->getMessage(), 'built_at' => now()]);
    }
}
