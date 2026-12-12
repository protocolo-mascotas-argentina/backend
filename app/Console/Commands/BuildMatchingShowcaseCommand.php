<?php

namespace App\Console\Commands;

use App\Actions\BuildMatchingShowcase;
use App\Models\MatchingShowcase;
use App\Services\MatchingShowcase\ShowcaseBuilder;
use App\Services\MatchingShowcase\ShowcaseNotBuildable;
use Illuminate\Console\Command;

/**
 * Builds (or rebuilds) the "así buscamos" showcase of one lost case for
 * /como-funciona. Scoring candidate photos may spend on embeddings, so
 * --dry-run tells how many pairs a real build would pay for.
 */
class BuildMatchingShowcaseCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:build-matching-showcase
        {mmn : MMN code of the lost pet ("MMN 1234" or just 1234)}
        {--dry-run : Report how many photo pairs would be scored and exit}
        {--no-spend : Build only with photo scores already stored}
        {--publish : Publish it when the snapshot passes the publish rule}';

    /**
     * @var string
     */
    protected $description = 'Build the frozen matching showcase of a lost case for the "Cómo funciona" page';

    public function handle(ShowcaseBuilder $builder, BuildMatchingShowcase $build): int
    {
        $lostPet = MatchingShowcase::resolveLostPet((string) $this->argument('mmn'));

        if ($lostPet === null) {
            $this->error(MatchingShowcase::lookupProblem((string) $this->argument('mmn')));

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            try {
                $pending = $builder->pendingPhotoPairs($lostPet);
            } catch (ShowcaseNotBuildable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            $this->info("Photo pairs a build would score (and may pay for): {$pending}");

            return self::SUCCESS;
        }

        $showcase = MatchingShowcase::query()->firstOrCreate(['lost_pet_id' => $lostPet->id]);
        $showcase->update(['build_requested_at' => now()]);

        $result = $build->execute($showcase, ! $this->option('no-spend'));

        if ($result === null) {
            $this->error((string) $showcase->refresh()->build_error);

            return self::FAILURE;
        }

        $this->table(['Stage', 'Survivors'], collect($result->snapshot['counts'])->map(fn (int $count, string $stage): array => [$stage, $count])->values()->all());
        $this->line("Photo pairs scored: {$result->photoPairsScored}");

        foreach ($result->warnings as $warning) {
            $this->warn($warning);
        }

        if ($this->option('publish') && $result->isPublishable()) {
            $showcase->update(['published_at' => now()]);
            $this->info('Published.');
        }

        return self::SUCCESS;
    }
}
