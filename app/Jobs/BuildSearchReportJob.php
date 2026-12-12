<?php

namespace App\Jobs;

use App\Models\SearchReport;
use App\Services\MatchingShowcase\ShowcaseBuilder;
use App\Services\MatchingShowcase\ShowcaseNotBuildable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Builds an owner's search report off the request: scoring the candidates'
 * photos can take a while, so it rides the photo similarity queue like the
 * showcases do.
 */
class BuildSearchReportJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public SearchReport $report)
    {
        $this->onQueue((string) config('biz.photo_similarity.queue'));
    }

    public function uniqueId(): string
    {
        return (string) $this->report->id;
    }

    public function handle(ShowcaseBuilder $builder): void
    {
        $this->report->loadMissing('lostPet');

        try {
            $result = $builder->build($this->report->lostPet, spend: true, untilToday: true);
        } catch (ShowcaseNotBuildable $e) {
            $this->report->update(['build_error' => $e->getMessage(), 'built_at' => now()]);

            return;
        }

        $this->report->update([
            'snapshot' => $result->snapshot,
            'built_at' => now(),
            'build_error' => null,
        ]);

        logger()->info("Search report built: SEARCH_REPORT_ID='{$this->report->id}' LOST_PET_ID='{$this->report->lost_pet_id}' PHOTO_PAIRS='{$result->photoPairsScored}'");
    }

    public function failed(Throwable $e): void
    {
        $this->report->update(['build_error' => $e->getMessage(), 'built_at' => now()]);
    }
}
