<?php

namespace App\Console\Commands\Background;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\SyncJourneyProgress;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Materialises the journey of every active case, and ticks off whatever the
 * platform can already see was done.
 *
 * Journeys are otherwise created lazily, the first time someone opens the case
 * or the first time the reminder runs. That leaves the newest cases — and the
 * ones whose family never comes back — without a journey at all, which is
 * exactly the group the team needs to see in the panel.
 */
class BuildJourneys extends Command
{
    protected $signature = 'app:build-journeys {--limit= : Maximum number of cases to process}';

    protected $description = 'Create the journey of every active lost and found case and auto-complete what is already done';

    public function handle(BuildJourney $builder, SyncJourneyProgress $sync): int
    {
        $limit = $this->resolveLimit();
        $created = 0;
        $completed = 0;
        $seen = 0;

        foreach ($this->activeCases($limit) as $pet) {
            $existed = $pet->journeyProgress()->exists();

            $progress = $builder->handle($pet);

            if ($progress === null) {
                continue;
            }

            $seen++;

            if (! $existed) {
                $created++;
            }

            $completed += $sync->handle($progress);
        }

        $this->info("Processed {$seen} case(s): {$created} new journey(s), {$completed} step(s) auto-completed.");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, Pet>
     */
    private function activeCases(?int $limit): Collection
    {
        $query = Pet::query()
            ->with(['lostPet', 'foundPet', 'seenPet', 'journeyProgress'])
            ->where(fn (Builder $q): Builder => $q
                ->whereHas('lostPet', $this->activeLost(...))
                ->orWhereHas('foundPet', $this->activeFound(...)))
            ->orderByDesc('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * @param  Builder<LostPet>  $query
     */
    private function activeLost(Builder $query): void
    {
        $query->where('status', PostStatus::ACTIVE->value);
    }

    /**
     * @param  Builder<FoundPet>  $query
     */
    private function activeFound(Builder $query): void
    {
        $query->where('status', PostStatus::ACTIVE->value);
    }

    private function resolveLimit(): ?int
    {
        $limit = $this->option('limit');

        if ($limit === null || $limit === '') {
            return null;
        }

        return max(1, (int) $limit);
    }
}
