<?php

namespace App\Console\Commands;

use App\Actions\CompletePetAttributes;
use App\Jobs\CompletePetAttributesJob;
use App\Models\Pet;
use App\Services\PetTriage\PetTriageValidatorService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Backfills the physical traits the matching engine compares on for pets whose
 * posts were created before AI completion existed, or whose run was skipped.
 */
class CompletePetAttributesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:complete-pet-attributes
        {--pet= : Complete a single pet by id}
        {--limit=0 : Maximum pets to process (0 = no limit)}
        {--force : Re-estimate traits that already hold a value}
        {--sync : Run inline instead of queueing, printing the outcome per pet}
        {--dry-run : List the pets that would be processed and exit}';

    /**
     * @var string
     */
    protected $description = 'Complete missing pet size, coat length and coat colors with AI so posts can be compared automatically';

    public function handle(
        PetTriageValidatorService $triageValidator,
        CompletePetAttributes $completer,
    ): int {
        if (! config('biz.pet_attributes.ai_enabled', true)) {
            $this->error('AI attribute completion is disabled (biz.pet_attributes.ai_enabled).');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $limit = (int) $this->option('limit');
        $sync = (bool) $this->option('sync');
        $dryRun = (bool) $this->option('dry-run');

        $query = Pet::query()
            ->where(function (Builder $builder): void {
                $builder->whereHas('lostPet')->orWhereHas('foundPet')->orWhereHas('seenPet');
            })
            ->orderByDesc('created_at');

        if ($petId = $this->option('pet')) {
            $query->whereKey($petId);
        } elseif (! $force) {
            $triageValidator->applyAnyMissingConstraint($query);
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $pets = $query->get();

        if ($pets->isEmpty()) {
            $this->info('No pets need attribute completion.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->listPets($pets, $triageValidator);

            return self::SUCCESS;
        }

        return $sync
            ? $this->runInline($pets, $completer, $force)
            : $this->queue($pets, $force);
    }

    /**
     * @param  Collection<int, Pet>  $pets
     */
    private function listPets(Collection $pets, PetTriageValidatorService $triageValidator): void
    {
        $this->table(
            ['Pet', 'Especie', 'Faltantes'],
            $pets->map(fn (Pet $pet): array => [
                $pet->getKey(),
                (string) $pet->species,
                implode(', ', $triageValidator->missingChecksForPet($pet)) ?: '—',
            ])->all()
        );

        $this->info("{$pets->count()} pet(s) would be processed.");
    }

    /**
     * @param  Collection<int, Pet>  $pets
     */
    private function queue(Collection $pets, bool $force): int
    {
        foreach ($pets as $pet) {
            CompletePetAttributesJob::dispatch($pet, $force);
        }

        $this->info("Queued {$pets->count()} pet(s) for AI attribute completion.");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Pet>  $pets
     */
    private function runInline(Collection $pets, CompletePetAttributes $completer, bool $force): int
    {
        $filled = 0;

        foreach ($pets as $pet) {
            $result = $completer->execute($pet, force: $force);

            if ($result['error'] !== null) {
                $this->warn("Pet {$pet->getKey()}: {$result['error']}");

                continue;
            }

            if ($result['changes'] === []) {
                $skipped = implode('; ', $result['skipped']) ?: 'nada para completar';
                $this->line("Pet {$pet->getKey()}: sin cambios ({$skipped})");

                continue;
            }

            $filled++;
            $summary = collect($result['changes'])
                ->map(fn (array $change, string $field): string => "{$field}={$change['new']}")
                ->implode(', ');

            $this->info("Pet {$pet->getKey()} [{$result['source']}]: {$summary}");
        }

        $this->info("Completed {$filled} of {$pets->count()} pet(s).");

        return self::SUCCESS;
    }
}
