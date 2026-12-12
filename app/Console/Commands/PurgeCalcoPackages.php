<?php

namespace App\Console\Commands;

use App\Models\CalcoPackage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes the ZIP of every calco package past its download window. The row,
 * its versions and its download log stay, so the code can still be verified.
 */
class PurgeCalcoPackages extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:purge-calco-packages {--dry-run : List the packages whose files would be deleted}';

    /**
     * @var string
     */
    protected $description = 'Delete calco package ZIPs once their download window has passed';

    public function handle(): int
    {
        $purged = 0;

        CalcoPackage::query()
            ->whereNull('purged_at')
            ->where('expires_at', '<=', now())
            ->lazyById()
            ->each(function (CalcoPackage $package) use (&$purged): void {
                if ($this->option('dry-run')) {
                    $this->line("{$package->code()} (venció {$package->expires_at->toDateString()})");

                    return;
                }

                Storage::disk(CalcoPackage::DISK)->deleteDirectory(CalcoPackage::directoryFor($package->id));
                $package->forceFill(['purged_at' => now()])->save();
                $purged++;
            });

        if (! $this->option('dry-run')) {
            $this->info("Purged {$purged} calco packages.");
        }

        return self::SUCCESS;
    }
}
