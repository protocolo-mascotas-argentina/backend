<?php

namespace App\Console\Commands;

use App\Actions\OptimizeAvatarImage;
use App\Models\Gathering;
use Illuminate\Console\Command;

class OptimizeGatheringAvatars extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:optimize-gathering-avatars
                            {--force : Force optimization even if already optimized}
                            {--gathering= : Optimize specific gathering by ID}
                            {--quality=85 : JPG quality (0-100)}
                            {--max-width=800 : Maximum width for avatars}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize all gathering avatar images to lightweight JPG format';

    /**
     * Execute the console command.
     */
    public function handle(OptimizeAvatarImage $optimizer): int
    {
        $quality = (int) $this->option('quality');
        $maxWidth = (int) $this->option('max-width');
        $gatheringId = $this->option('gathering');

        $this->info('Starting gathering avatar optimization...');
        $this->info("Settings: Quality={$quality}, Max Width={$maxWidth}px");

        // Get gatherings to process
        $query = Gathering::query();

        if ($gatheringId) {
            $query->where('id', $gatheringId);
        }

        $gatherings = $query->get();

        if ($gatherings->isEmpty()) {
            $this->warn('No gatherings found to process.');

            return self::FAILURE;
        }

        $this->info("Found {$gatherings->count()} gathering(s) to process.");

        $progressBar = $this->output->createProgressBar($gatherings->count());
        $progressBar->start();

        $stats = [
            'processed' => 0,
            'optimized' => 0,
            'skipped' => 0,
            'failed' => 0,
            'total_savings' => 0,
        ];

        foreach ($gatherings as $gathering) {
            $progressBar->advance();

            $media = $gathering->getFirstMedia('avatar');

            if (! $media) {
                $stats['skipped']++;

                continue;
            }

            // Skip if already JPG and not forcing
            if (! $this->option('force') && $media->mime_type === 'image/jpeg') {
                $originalSize = $media->size;

                // Check if file is already reasonably small (< 200KB)
                if ($originalSize < 200000) {
                    $stats['skipped']++;

                    continue;
                }
            }

            $originalSize = $media->size;
            $result = $optimizer->optimizeMedia($media, $maxWidth, $quality);

            $stats['processed']++;

            if ($result) {
                $stats['optimized']++;

                // Refresh media to get updated size
                $media->refresh();
                $newSize = $media->size;
                $savings = $originalSize - $newSize;

                if ($savings > 0) {
                    $stats['total_savings'] += $savings;
                }
            } else {
                $stats['failed']++;
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        // Display results
        $this->info('Optimization complete!');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Gatherings Processed', $stats['processed']],
                ['Successfully Optimized', $stats['optimized']],
                ['Skipped (already optimized)', $stats['skipped']],
                ['Failed', $stats['failed']],
                ['Total Space Saved', $this->formatBytes($stats['total_savings'])],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * Format bytes to human-readable format.
     */
    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, 2).' '.$units[$pow];
    }
}
