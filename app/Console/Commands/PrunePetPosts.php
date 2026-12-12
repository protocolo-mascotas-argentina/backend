<?php

namespace App\Console\Commands;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Pruning\PetPostPruner;
use App\Services\Pruning\PrunePolicy;
use App\Services\Pruning\PruneVerdict;
use App\Services\Pruning\SeenPostPrunePolicy;
use App\Settings\PruningSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Archives old posts that no longer help anyone (PetPostPruner). Scheduled
 * daily; does nothing while PruningSettings::enabled is off, except --dry-run,
 * which only counts what would go and what holds the rest back.
 */
class PrunePetPosts extends Command
{
    protected $signature = 'app:prune-pet-posts
        {--kind=seen : Which posts (only seen for now)}
        {--dry-run : Count what would be pruned without touching anything}
        {--limit= : Most posts to prune this run (default: PruningSettings::dailyLimit)}';

    protected $description = 'Archive old posts into tombstones and delete everything linked to them';

    public function handle(PetPostPruner $pruner, PruningSettings $settings): int
    {
        $policy = $this->policy((string) $this->option('kind'));

        if ($policy === null) {
            $this->error('Unknown or unsupported kind. Supported: seen.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $settings->enabled) {
            $this->info('Pruning is switched off (PruningSettings::enabled).');

            return self::SUCCESS;
        }

        $limit = max(0, (int) ($this->option('limit') ?? $settings->dailyLimit));
        $cutoff = now()->subDays($policy->afterDays());

        /** @var array<string, int> $counts */
        $counts = array_fill_keys(array_map(fn (PruneVerdict $verdict): string => $verdict->value, PruneVerdict::cases()), 0);
        $pruned = 0;
        $failed = 0;

        foreach ($policy->candidates($cutoff)->lazyById(200) as $post) {
            /** @var LostPet|FoundPet|SeenPet $post */
            $verdict = $policy->verdict($post, $cutoff);
            $counts[$verdict->value]++;

            if ($dryRun || $verdict !== PruneVerdict::Prunable) {
                continue;
            }

            if ($pruned >= $limit) {
                break;
            }

            try {
                $pruner->prune($policy, $post);
                $pruned++;
            } catch (Throwable $e) {
                $failed++;
                Log::error("PRUNE: {$policy->kind()->value} post #{$post->getKey()} failed: {$e->getMessage()}");
                $this->warn("#{$post->getKey()} failed: {$e->getMessage()}");
            }
        }

        $this->table(
            ['Veredicto', 'Publicaciones'],
            array_map(fn (PruneVerdict $verdict): array => [$verdict->label(), $counts[$verdict->value]], PruneVerdict::cases()),
        );

        $this->info($dryRun
            ? "Dry run: nothing was touched (cutoff {$cutoff->toDateString()})."
            : "Pruned {$pruned}, failed {$failed} (cutoff {$cutoff->toDateString()}, limit {$limit}).");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function policy(string $kind): ?PrunePolicy
    {
        return match (PetPostKind::tryFrom($kind)) {
            PetPostKind::Seen => app(SeenPostPrunePolicy::class),
            default => null,
        };
    }
}
