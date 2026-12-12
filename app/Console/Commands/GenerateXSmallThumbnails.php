<?php

namespace App\Console\Commands;

use App\Actions\GenerateXSmallThumbnail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

class GenerateXSmallThumbnails extends Command
{
    protected $signature = 'app:generate-xsmall-thumbnails
                            {--status=active : Filter by post status (active, all)}
                            {--limit=0 : Limit number of posts to process (0 = no limit)}
                            {--dry-run : Show what would be processed without generating thumbnails}';

    protected $description = 'Generate extra-small square thumbnails (72x72) for the pet marquee widget';

    public function handle(GenerateXSmallThumbnail $generator): int
    {
        $status = $this->option('status');
        $limit = (int) $this->option('limit');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No thumbnails will be generated');
        }

        $posts = $this->collectPosts($status, $limit);

        if ($posts->isEmpty()) {
            $this->warn('No posts found to process.');

            return self::SUCCESS;
        }

        $this->info("Processing {$posts->count()} post(s)...");

        $progressBar = $this->output->createProgressBar($posts->count());
        $progressBar->start();

        $successCount = 0;
        $skippedCount = 0;
        $failureCount = 0;

        foreach ($posts as $post) {
            $progressBar->advance();

            $directory = 'public/uploads/'.$post->token;

            if (! $post->token || ! \Storage::exists($directory)) {
                $skippedCount++;

                continue;
            }

            if (\Storage::exists($directory.'/xsmall_thumb.jpg')) {
                $skippedCount++;

                continue;
            }

            if ($dryRun) {
                $successCount++;

                continue;
            }

            $result = $generator->execute($directory);

            if ($result) {
                $successCount++;
            } else {
                $failureCount++;
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info('XSmall thumbnail generation completed!');
        $this->table(
            ['Status', 'Count'],
            [
                ['Generated', $successCount],
                ['Failed', $failureCount],
                ['Skipped', $skippedCount],
                ['Total', $posts->count()],
            ]
        );

        return self::SUCCESS;
    }

    protected function collectPosts(string $status, int $limit): \Illuminate\Support\Collection
    {
        $query = function ($model) use ($status, $limit) {
            $q = $model::query()->whereNotNull('token');

            if ($status === 'active') {
                $q->where('status', PostStatus::ACTIVE->value);
            }

            if ($limit > 0) {
                $q->latest('id')->take($limit);
            }

            return $q->get(['id', 'token']);
        };

        return collect()
            ->merge($query(LostPet::class))
            ->merge($query(FoundPet::class))
            ->merge($query(SeenPet::class));
    }
}
