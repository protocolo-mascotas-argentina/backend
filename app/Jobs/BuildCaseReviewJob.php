<?php

namespace App\Jobs;

use App\Enums\CaseReviewRunStatus;
use App\Models\CaseReviewRun;
use App\Services\CaseReview\CaseReviewBuilder;
use App\Services\CaseReview\CaseReviewNotBuildable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Builds a "Repaso caso por caso" run off the request. A run that spends on
 * photo scores rides the photo similarity queue like the search reports do;
 * otherwise it reads stored data alone.
 */
class BuildCaseReviewJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public CaseReviewRun $run, public bool $spend = false)
    {
        if ($spend) {
            $this->onQueue((string) config('biz.photo_similarity.queue'));
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->run->id;
    }

    public function handle(CaseReviewBuilder $builder): void
    {
        try {
            $run = $builder->build($this->run, $this->spend);
        } catch (CaseReviewNotBuildable $e) {
            $this->markFailed($e->getMessage());

            return;
        }

        logger()->info("Case review built: RUN_ID='{$run->id}' LOST_PET_ID='{$run->lost_pet_id}' SCANNED='{$run->scanned_count}' ITEMS='{$run->items_count}' PHOTO_PAIRS='{$run->photo_pairs_scored}'");
    }

    public function failed(Throwable $e): void
    {
        $this->markFailed('No pudimos armar el repaso. Probá de nuevo en un rato.');
        logger()->error("Case review failed: RUN_ID='{$this->run->id}' ERROR='{$e->getMessage()}'");
    }

    private function markFailed(string $message): void
    {
        $this->run->update(['status' => CaseReviewRunStatus::Failed, 'error' => $message]);
    }
}
