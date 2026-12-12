<?php

namespace App\Console\Commands;

use App\Actions\EmbedPetPhotos;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Embeds the photos of active posts with enough apoyos, so "buscar por foto"
 * has a corpus to search. Unlike app:score-photo-similarity it scores no
 * pairs: it only makes sure the photos have vectors. Photos already handled
 * for the configured model are not paid for again.
 *
 * `--heartbeat-days` also takes lost and found posts (active or expired) whose
 * owner showed signs of life within that window. A post never renewed counts
 * from its creation date, so every recent post is included too.
 */
class BackfillPhotoEmbeddings extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:backfill-photo-embeddings
        {--min-supports= : Minimum apoyos a post needs (default: biz.photo_similarity.min_supports)}
        {--heartbeat-days= : Also include lost/found posts with owner activity within this many days}
        {--limit=0 : Maximum posts to process (0 = no limit)}
        {--dry-run : List the posts that would be processed and exit}';

    /**
     * @var string
     */
    protected $description = 'Embed the photos of active supported posts so the photo search can find them';

    public function handle(EmbedPetPhotos $embedder): int
    {
        $minSupports = $this->option('min-supports') !== null
            ? max(0, (int) $this->option('min-supports'))
            : max(1, (int) config('biz.photo_similarity.min_supports', 1));

        $heartbeatDays = $this->option('heartbeat-days') !== null ? max(1, (int) $this->option('heartbeat-days')) : null;

        $posts = $this->activePosts($minSupports);

        if ($heartbeatDays !== null) {
            $posts = $posts
                ->concat($this->recentlyActivePosts($heartbeatDays))
                ->unique(fn (LostPet|FoundPet|SeenPet $post): string => $post->getMorphClass().':'.$post->getKey())
                ->values();
        }

        if ((int) $this->option('limit') > 0) {
            $posts = $posts->take((int) $this->option('limit'));
        }

        if ($posts->isEmpty()) {
            $this->info($heartbeatDays === null
                ? "No active posts with at least {$minSupports} apoyos."
                : "No active posts with at least {$minSupports} apoyos nor owner activity in the last {$heartbeatDays} days.");

            return self::SUCCESS;
        }

        $this->info($posts->count().' posts to process.');

        foreach ($posts as $post) {
            $label = class_basename($post).' #'.$post->getKey().' ('.$post->supports_count.' apoyos'
                .($heartbeatDays !== null && ! $post instanceof SeenPet ? ', última actividad '.$post->lastHeartbeatAt()?->toDateString() : '')
                .')';

            if ($this->option('dry-run') || $post->petable === null) {
                $this->line($label);

                continue;
            }

            $count = $embedder->execute($post->petable)->count();
            $this->line("{$label}: {$count} fotos con embedding");
        }

        if (! $this->option('dry-run')) {
            $report = $embedder->report();
            $this->info("Embedded {$report['embedded']} new photos.");

            foreach ($report['errors'] as $error) {
                $this->warn($error);
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, LostPet|FoundPet|SeenPet>
     */
    private function activePosts(int $minSupports): Collection
    {
        return collect([LostPet::class, FoundPet::class, SeenPet::class])
            ->flatMap(fn (string $model): Collection => $model::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->where('supports_count', '>=', $minSupports)
                ->with('petable')
                ->orderByDesc('supports_count')
                ->get())
            ->sortByDesc('supports_count')
            ->values();
    }

    /**
     * Lost and found posts, active or expired, whose owner gave a sign of life
     * since the threshold. Seen posts carry no heartbeat.
     *
     * @return Collection<int, LostPet|FoundPet>
     */
    private function recentlyActivePosts(int $days): Collection
    {
        $threshold = now()->subDays($days);

        return collect([LostPet::class, FoundPet::class])
            ->flatMap(fn (string $model): Collection => $model::query()
                ->whereIn('status', [PostStatus::ACTIVE->value, PostStatus::EXPIRED->value])
                ->where(fn (Builder $query): Builder => $query
                    ->where('last_heartbeat_at', '>=', $threshold)
                    ->orWhere(fn (Builder $query): Builder => $query->whereNull('last_heartbeat_at')->where('created_at', '>=', $threshold)))
                ->with('petable')
                ->latest('last_heartbeat_at')
                ->get())
            ->values();
    }
}
