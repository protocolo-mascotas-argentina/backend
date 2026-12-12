<?php

namespace App\Console\Commands;

use App\Models\Link;
use App\Services\Links\PostLinkService;
use App\Utils\Enums\LinkStatus;
use Illuminate\Console\Command;

class CheckLinksValidity extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-links-validity {--all : Re-evaluate every link, including ones a moderator already reviewed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Re-run the safety verdict on external post links (backfill after allowlist changes)';

    public function handle(PostLinkService $postLinks): int
    {
        $query = Link::query()->with('linkable');

        if (! $this->option('all')) {
            $query->whereNull('reviewed_at')
                ->whereIn('status', [LinkStatus::UNVERIFIED->value, LinkStatus::SAFE->value]);
        }

        $updated = 0;

        $query->chunkById(200, function ($links) use ($postLinks, &$updated) {
            foreach ($links as $link) {
                $before = [$link->status, $link->visibility, $link->url];

                $postLinks->reevaluate($link);

                if ($before !== [$link->status, $link->visibility, $link->url]) {
                    $updated++;
                    $this->line("Link {$link->id} [{$link->url}] → {$link->status->label()}");
                }
            }
        });

        $this->info("Links re-evaluated. {$updated} updated.");

        return self::SUCCESS;
    }
}
