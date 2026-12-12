<?php

namespace App\Console\Commands;

use App\Actions\ApplyMediaWatermark;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ApplyWatermarkToExistingPhotos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:apply-watermark-to-existing-photos
                            {--pet-id= : Only process photos for a specific pet ID}
                            {--dry-run : Show what would be processed without actually applying watermarks}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apply watermark stamp to existing additional photos in the photos collection';

    /**
     * Execute the console command.
     */
    public function handle(ApplyMediaWatermark $watermarkApplier): int
    {
        $petId = $this->option('pet-id');
        $dryRun = $this->option('dry-run');

        $this->info('🎨 Starting watermark application process...');

        if ($dryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }

        // Query media items in the 'photos' collection
        $query = Media::where('collection_name', 'photos');

        if ($petId) {
            $query->where('model_type', 'App\Models\Pet')
                ->where('model_id', $petId);
            $this->info("Filtering for Pet ID: {$petId}");
        }

        $mediaItems = $query->get();

        if ($mediaItems->isEmpty()) {
            $this->warn('No photos found to process.');

            return self::SUCCESS;
        }

        $this->info("Found {$mediaItems->count()} photo(s) to process.");

        $progressBar = $this->output->createProgressBar($mediaItems->count());
        $progressBar->start();

        $successCount = 0;
        $failureCount = 0;
        $skippedCount = 0;

        foreach ($mediaItems as $media) {
            $progressBar->advance();

            // Check if file exists
            if (! file_exists($media->getPath())) {
                $this->newLine();
                $this->warn("  ⚠️  Skipping Media ID {$media->id}: File not found at {$media->getPath()}");
                $skippedCount++;

                continue;
            }

            if ($dryRun) {
                $this->newLine();
                $this->line("  📋 Would watermark: Media ID {$media->id} - {$media->file_name}");
                $successCount++;

                continue;
            }

            // Apply watermark
            $result = $watermarkApplier->execute($media);

            if ($result) {
                $successCount++;
            } else {
                $failureCount++;
                $this->newLine();
                $this->error("  ❌ Failed to watermark Media ID {$media->id}");
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        // Summary
        $this->info('✨ Watermark application completed!');
        $this->table(
            ['Status', 'Count'],
            [
                ['✅ Successful', $successCount],
                ['❌ Failed', $failureCount],
                ['⚠️  Skipped', $skippedCount],
                ['📊 Total', $mediaItems->count()],
            ]
        );

        return self::SUCCESS;
    }
}
