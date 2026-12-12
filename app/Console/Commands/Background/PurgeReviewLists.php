<?php

namespace App\Console\Commands\Background;

use App\Models\ReviewList;
use Illuminate\Console\Command;

/**
 * Drops review lists once their grace period after expiry is over, with every
 * entry, recipient and answer hanging off them. Votes already synced to the
 * pairs are not touched: they belong to the pairs, not to the list.
 */
class PurgeReviewLists extends Command
{
    protected $signature = 'app:purge-review-lists {--dry-run : Only count what would be purged}';

    protected $description = 'Delete review lists that expired more than the grace period ago';

    public function handle(): int
    {
        $query = ReviewList::query()->purgeable();

        if ($this->option('dry-run')) {
            $this->info("{$query->count()} listas para eliminar.");

            return self::SUCCESS;
        }

        $purged = 0;

        $query->chunkById(100, function ($reviewLists) use (&$purged): void {
            foreach ($reviewLists as $reviewList) {
                $reviewList->delete();
                $purged++;
            }
        });

        if ($purged > 0) {
            activity()
                ->withProperties(['type' => 'info', 'purged' => $purged])
                ->log('eliminó listas de revisión vencidas');
        }

        $this->info("{$purged} listas eliminadas.");

        return self::SUCCESS;
    }
}
