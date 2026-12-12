<?php

namespace App\Console\Commands;

use App\Actions\OptimizeAvatarImage;
use App\Models\Profile;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class OptimizeUserAvatars extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:optimize-user-avatars
                            {--user= : Only process the avatar of this user ID}
                            {--force : Regenerate conversions even when they already exist}
                            {--threshold=3 : Size in MB above which the original is optimized too}
                            {--quality=85 : JPG quality (0-100) applied when optimizing originals}
                            {--max-width=1600 : Maximum width for optimized originals}
                            {--dry-run : Report what would be done without writing any file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate optimized thumbnails for every uploaded user avatar, optimizing originals heavier than the threshold';

    /**
     * @var array<string, int>
     */
    protected array $stats = [
        'processed' => 0,
        'thumbnails' => 0,
        'originals_optimized' => 0,
        'originals_kept' => 0,
        'skipped' => 0,
        'failed' => 0,
        'total_savings' => 0,
    ];

    public function handle(OptimizeAvatarImage $optimizer, FileManipulator $fileManipulator): int
    {
        $thresholdBytes = (int) round(((float) $this->option('threshold')) * 1024 * 1024);
        $quality = (int) $this->option('quality');
        $maxWidth = (int) $this->option('max-width');
        $dryRun = (bool) $this->option('dry-run');

        $profiles = $this->profilesWithAvatar();

        if ($profiles->count() === 0) {
            $this->warn('No user avatars found to process.');

            return self::SUCCESS;
        }

        $this->info("Found {$profiles->count()} user avatar(s) to process.");
        $this->info('Originals above '.$this->formatBytes($thresholdBytes)." are optimized to {$maxWidth}px / quality {$quality}.");

        if ($dryRun) {
            $this->comment('Dry run: no file will be written.');
        }

        $progressBar = $this->output->createProgressBar($profiles->count());
        $progressBar->start();

        $profiles->each(function (Profile $profile) use ($optimizer, $fileManipulator, $thresholdBytes, $quality, $maxWidth, $dryRun, $progressBar): void {
            $progressBar->advance();

            $media = $profile->getFirstMedia('avatar');

            if (! $media || ! $this->mediaFileExists($media)) {
                $this->stats['skipped']++;

                return;
            }

            $this->stats['processed']++;

            $originalSize = (int) filesize($media->getPath());
            $originalOptimized = false;

            if ($originalSize > $thresholdBytes) {
                if ($dryRun) {
                    $this->stats['originals_optimized']++;
                } else {
                    $originalOptimized = $optimizer->optimizeMedia($media, $maxWidth, $quality);

                    if (! $originalOptimized) {
                        $this->stats['failed']++;

                        return;
                    }

                    $this->stats['originals_optimized']++;
                    $this->stats['total_savings'] += max($originalSize - (int) $media->refresh()->size, 0);
                }
            } else {
                $this->stats['originals_kept']++;
            }

            if ($dryRun) {
                $this->stats['thumbnails']++;

                return;
            }

            if ($this->regenerateConversions($fileManipulator, $media, $originalOptimized)) {
                $this->stats['thumbnails']++;
            } else {
                $this->stats['failed']++;
            }
        });

        $progressBar->finish();
        $this->newLine(2);

        $this->info('Avatar optimization complete!');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Avatars processed', $this->stats['processed']],
                ['Thumbnails generated', $this->stats['thumbnails']],
                ['Originals optimized', $this->stats['originals_optimized']],
                ['Originals kept as is', $this->stats['originals_kept']],
                ['Skipped (no avatar or missing file)', $this->stats['skipped']],
                ['Failed', $this->stats['failed']],
                ['Total space saved', $this->formatBytes($this->stats['total_savings'])],
            ]
        );

        return $this->stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return Collection<int, Profile>
     */
    protected function profilesWithAvatar(): Collection
    {
        return Profile::query()
            ->whereHas('media', fn (Builder $query) => $query->where('collection_name', 'avatar'))
            ->when($this->option('user'), fn (Builder $query, $userId) => $query->where('user_id', $userId))
            ->with('media')
            ->get();
    }

    protected function mediaFileExists(Media $media): bool
    {
        try {
            return file_exists($media->getPath());
        } catch (Throwable $e) {
            logger()->error("Avatar media path unavailable: {$e->getMessage()}", ['media_id' => $media->id]);

            return false;
        }
    }

    /**
     * Rebuild the avatar conversions. Existing ones are reused unless the
     * original changed or --force was passed.
     */
    protected function regenerateConversions(FileManipulator $fileManipulator, Media $media, bool $originalOptimized): bool
    {
        $onlyMissing = ! $originalOptimized && ! $this->option('force');

        try {
            $fileManipulator->createDerivedFiles($media, onlyMissing: $onlyMissing);

            return true;
        } catch (Throwable $e) {
            logger()->error("Avatar conversion generation failed: {$e->getMessage()}", [
                'media_id' => $media->id,
                'exception' => $e,
            ]);

            return false;
        }
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = (int) floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, 2).' '.$units[$pow];
    }
}
