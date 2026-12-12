<?php

namespace App\Console\Commands\Support;

use App\Models\FormSubmission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class FindOrphanUploadedMedia extends Command
{
    protected $signature = 'app:find-orphan-uploaded-media {--path=uploads : Directory inside the public disk to scan} {--delete : Delete orphan directories}';

    protected $description = 'Find upload directories whose event id does not exist in form submissions';

    public function handle(): int
    {
        $path = trim((string) $this->option('path'), '/');

        if (! Storage::disk('public')->exists($path)) {
            $this->error("Directory not found on public disk: {$path}");

            return self::FAILURE;
        }

        $directories = Storage::disk('public')->directories($path);

        if (empty($directories)) {
            $this->info("No directories found in {$path}.");

            return self::SUCCESS;
        }

        $eventIds = collect($directories)
            ->map(fn (string $directory): string => basename($directory))
            ->values();

        $existingEventIds = FormSubmission::query()
            ->whereIn('event_id', $eventIds)
            ->pluck('event_id')
            ->all();

        $existingEventIdLookup = array_fill_keys($existingEventIds, true);

        $orphanDirectories = collect($directories)
            ->filter(fn (string $directory): bool => ! isset($existingEventIdLookup[basename($directory)]))
            ->values();

        if ($orphanDirectories->isEmpty()) {
            $this->info('No orphan upload directories found.');

            return self::SUCCESS;
        }

        $totalOrphans = $orphanDirectories->count();
        $label = $totalOrphans === 1 ? 'directory' : 'directories';

        $this->warn("Found {$totalOrphans} orphan upload {$label}:");

        foreach ($orphanDirectories as $directory) {
            $this->line($directory);
        }

        if (! $this->option('delete')) {
            return self::SUCCESS;
        }

        if (! $this->confirm('Delete orphan directories?', false)) {
            $this->info('No directories were deleted.');

            return self::SUCCESS;
        }

        foreach ($orphanDirectories as $directory) {
            Storage::disk('public')->deleteDirectory($directory);
            $this->line("Deleted {$directory}");
        }

        $this->info('Orphan directories deleted.');

        return self::SUCCESS;
    }
}
