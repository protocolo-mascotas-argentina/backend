<?php

namespace App\Console\Commands;

use App\Models\PhotoLookup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes the photos uploaded to "buscar por foto" once the retention period
 * runs out. The search record and its results stay; only the files go.
 */
class PurgePhotoLookupImages extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:purge-photo-lookup-images {--dry-run : List the searches whose photos would be deleted}';

    /**
     * @var string
     */
    protected $description = 'Delete photo search uploads older than biz.photo_lookup.retention_days';

    public function handle(): int
    {
        $cutoff = now()->subDays(max(1, (int) config('biz.photo_lookup.retention_days', 30)));
        $purged = 0;

        PhotoLookup::query()
            ->whereNull('images_purged_at')
            ->where('created_at', '<', $cutoff)
            ->lazyById()
            ->each(function (PhotoLookup $lookup) use (&$purged): void {
                if ($this->option('dry-run')) {
                    $this->line("Búsqueda #{$lookup->getKey()} ({$lookup->created_at->toDateString()})");

                    return;
                }

                Storage::disk(PhotoLookup::DISK)->deleteDirectory(PhotoLookup::directoryFor($lookup->getKey()));
                $lookup->update(['images_purged_at' => now()]);
                $purged++;
            });

        if (! $this->option('dry-run')) {
            $this->info("Purged photos of {$purged} searches.");
        }

        return self::SUCCESS;
    }
}
