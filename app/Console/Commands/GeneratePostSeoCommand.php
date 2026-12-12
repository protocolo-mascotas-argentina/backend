<?php

namespace App\Console\Commands;

use App\Jobs\GeneratePostSeoJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

class GeneratePostSeoCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:generate-post-seo
        {--type=all : Post type to backfill: lost, found, seen or all}
        {--force : Regenerate posts that already have SEO copy}
        {--include-edited : With --force, also overwrite copy a moderator corrected by hand}
        {--limit=0 : Maximum posts to queue (0 = no limit)}';

    /**
     * @var string
     */
    protected $description = 'Queue search-engine-friendly copy generation for existing pet posts';

    public function handle(): int
    {
        $type = (string) $this->option('type');
        $force = (bool) $this->option('force');
        $includeEdited = (bool) $this->option('include-edited');
        $limit = (int) $this->option('limit');

        $models = match ($type) {
            'lost' => ['lost' => LostPet::class],
            'found' => ['found' => FoundPet::class],
            'seen' => ['seen' => SeenPet::class],
            'all' => ['lost' => LostPet::class, 'found' => FoundPet::class, 'seen' => SeenPet::class],
            default => [],
        };

        if ($models === []) {
            $this->error("Invalid --type '{$type}'. Use lost, found, seen or all.");

            return self::FAILURE;
        }

        $queued = 0;

        foreach ($models as $label => $class) {
            $query = $class::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->whereNotNull('petable_id')
                ->whereNotNull('location_id');

            if (! $force) {
                $query->whereNull('seo_generated_at');
            } elseif (! $includeEdited) {
                $query->whereNull('seo_edited_at');
            }

            $this->info("Queuing {$label} posts...");

            $query->chunkById(100, function ($posts) use (&$queued, $force, $limit): bool {
                foreach ($posts as $post) {
                    GeneratePostSeoJob::dispatch($post, $force);
                    $queued++;

                    if ($limit > 0 && $queued >= $limit) {
                        return false;
                    }
                }

                return true;
            });

            if ($limit > 0 && $queued >= $limit) {
                break;
            }
        }

        $this->info("Queued {$queued} post(s) for SEO generation.");

        return self::SUCCESS;
    }
}
