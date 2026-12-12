<?php

namespace App\Console\Commands\Background;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class FindOrphanedMediaFiles extends Command
{
    protected $signature = 'media:find-orphaned-files {--dry-run : Only list orphaned files, do not delete}';

    protected $description = 'List (and optionally delete) files on disk not registered in the media table';

    public function handle(): int
    {
        $disk = 'public';
        $prefix = ltrim(config('media-library.prefix', 'media'), '/');
        $mediaRoot = storage_path("app/public/{$prefix}");

        if (! File::exists($mediaRoot)) {
            $this->error("Directory does not exist: $mediaRoot");

            return Command::FAILURE;
        }

        $this->info("🔍 Scanning $mediaRoot for orphaned files...");

        $files = File::allFiles($mediaRoot);
        $orphans = [];

        foreach ($files as $file) {
            $relativePath = str_replace(storage_path('app/public/').'/', '', $file->getRealPath());

            $existsInDb = Media::query()
                ->where('disk', $disk)
                ->get()
                ->contains(function (Media $media) use ($relativePath) {
                    return $media->getPath() === $relativePath;
                });

            if (! $existsInDb) {
                $orphans[] = $file->getRealPath();
            }
        }

        if (empty($orphans)) {
            $this->info('✅ No orphaned files found.');

            return Command::SUCCESS;
        }

        $this->warn('⚠️ Found '.count($orphans).' orphaned files:');

        foreach ($orphans as $orphan) {
            $this->line("- $orphan");
        }

        if ($this->option('dry-run')) {
            $this->info('🧪 Dry run mode — no files were deleted.');

            return Command::SUCCESS;
        }

        if ($this->confirm('❌ Delete these orphaned files?', true)) {
            foreach ($orphans as $path) {
                File::delete($path);
            }
            $this->info('🧹 Orphaned files deleted.');
        } else {
            $this->info('❌ No files were deleted.');
        }

        $this->info('🧽 Checking for empty directories...');
        $this->deleteEmptyDirectories($mediaRoot);
        $this->info('✅ Empty directories removed.');

        return Command::SUCCESS;
    }

    protected function deleteEmptyDirectories(string $path): void
    {
        $directories = $this->getAllDirectoriesRecursive($path);

        // Sort deeper dirs first so we clean bottom-up
        usort($directories, fn ($a, $b) => strlen($b) - strlen($a));

        foreach ($directories as $dir) {
            if (count(File::files($dir)) === 0 && count(File::directories($dir)) === 0) {
                File::deleteDirectory($dir);
                $this->line("🗑 Deleted empty directory: $dir");
            }
        }
    }

    protected function getAllDirectoriesRecursive(string $path): array
    {
        $dirs = [];

        foreach (File::directories($path) as $dir) {
            $dirs[] = $dir;
            $dirs = array_merge($dirs, $this->getAllDirectoriesRecursive($dir));
        }

        return $dirs;
    }
}
