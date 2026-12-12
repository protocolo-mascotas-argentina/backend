<?php

namespace App\Console\Commands;

use App\Enums\CaseReviewRunStatus;
use App\Models\CaseReviewRun;
use App\Models\LostPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

/**
 * Deletes the "Repaso caso por caso" runs of lost cases closed long enough
 * ago, with their slides and marks. Spares stay: they name the pair itself
 * and are moderation's record. Runs stuck building (a lost worker) are failed
 * so the family can ask again.
 */
class PruneCaseReviews extends Command
{
    protected $signature = 'app:prune-case-reviews {--dry-run : Count what would be pruned without touching anything}';

    protected $description = 'Delete case review runs of lost posts closed for a while';

    public const DAYS_AFTER_CLOSING = 90;

    public const STUCK_HOURS = 6;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $closed = LostPet::query()
            ->where('status', '!=', PostStatus::ACTIVE->value)
            ->where('updated_at', '<', now()->subDays(self::DAYS_AFTER_CLOSING))
            ->select('id');

        $runs = CaseReviewRun::query()->whereIn('lost_pet_id', $closed);
        $stuck = CaseReviewRun::query()
            ->where('status', CaseReviewRunStatus::Building)
            ->where('created_at', '<', now()->subHours(self::STUCK_HOURS));

        $pruned = $dryRun ? (clone $runs)->count() : $runs->delete();
        $failed = $dryRun ? (clone $stuck)->count() : $stuck->update([
            'status' => CaseReviewRunStatus::Failed,
            'error' => 'El armado del repaso se interrumpió. Podés pedirlo de nuevo.',
        ]);

        $this->table(['Registro', $dryRun ? 'A purgar' : 'Purgados'], [
            ['case_review_runs de casos cerrados', $pruned],
            ['case_review_runs trabados', $failed],
        ]);

        return self::SUCCESS;
    }
}
