<?php

namespace App\Console\Commands;

use App\Models\QuickSearch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Applies the "Búsqueda rápida" retention: uploaded photos go after
 * `biz.quick_search.image_retention_days`, and the whole search (query,
 * parsed filters, feedback) after `biz.quick_search.log_retention_days`.
 */
class PurgeQuickSearches extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:purge-quick-searches {--dry-run : Only count what would be purged}';

    /**
     * @var string
     */
    protected $description = 'Delete quick search photos and old quick search records past their retention';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $imageCutoff = now()->subDays(max(1, (int) config('biz.quick_search.image_retention_days', 7)));
        $logCutoff = now()->subDays(max(1, (int) config('biz.quick_search.log_retention_days', 90)));
        $images = 0;
        $searches = 0;

        QuickSearch::query()
            ->whereNotNull('image_path')
            ->whereNull('image_purged_at')
            ->where('created_at', '<', $imageCutoff)
            ->lazyById()
            ->each(function (QuickSearch $search) use ($dryRun, &$images): void {
                $images++;

                if (! $dryRun) {
                    Storage::disk(QuickSearch::DISK)->deleteDirectory(QuickSearch::directoryFor($search->getKey()));
                    $search->update(['image_purged_at' => now()]);
                }
            });

        QuickSearch::query()
            ->where('created_at', '<', $logCutoff)
            ->lazyById()
            ->each(function (QuickSearch $search) use ($dryRun, &$searches): void {
                $searches++;

                if (! $dryRun) {
                    Storage::disk(QuickSearch::DISK)->deleteDirectory(QuickSearch::directoryFor($search->getKey()));
                    $search->delete();
                }
            });

        $this->info(($dryRun ? 'Would purge' : 'Purged')." photos of {$images} searches and {$searches} old searches.");

        return self::SUCCESS;
    }
}
