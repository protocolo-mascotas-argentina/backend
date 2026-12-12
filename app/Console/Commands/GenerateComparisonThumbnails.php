<?php

namespace App\Console\Commands;

use App\Models\PetComparison;
use App\Services\Comparison\ComparisonThumbnail;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/**
 * Rebuilds the composite picture of a coincidence.
 *
 * Pages build it on demand, so this is for the cases demand will not cover:
 * a redesign of the picture, a photo swapped on a post that left the
 * comparison row untouched, or warming the cache before a batch of links goes
 * out so the first family to open one does not wait for the render.
 */
class GenerateComparisonThumbnails extends Command
{
    protected $signature = 'app:generate-comparison-thumbnails
                            {--comparison= : Rebuild only this comparison (id or MMS reference)}
                            {--missing : Only build the ones that have no cached picture}
                            {--limit=0 : Stop after this many (0 = no limit)}';

    protected $description = 'Rebuild the side-by-side picture shared for pet comparisons';

    public function handle(ComparisonThumbnail $thumbnails): int
    {
        $comparisons = $this->comparisons();

        if ($comparisons->isEmpty()) {
            $this->warn('No comparisons to process.');

            return self::SUCCESS;
        }

        $this->info("Processing {$comparisons->count()} comparison(s)...");

        $built = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($comparisons as $comparison) {
            if ($this->option('missing') && $thumbnails->exists($comparison)) {
                $skipped++;

                continue;
            }

            if ($thumbnails->generate($comparison)) {
                $built++;
                $this->line("  {$comparison->reference()} → ".$thumbnails->path($comparison));

                continue;
            }

            $failed++;
            $this->error("  {$comparison->reference()} could not be rendered, see the log.");
        }

        $this->newLine();
        $this->info("Built: {$built} · Skipped: {$skipped} · Failed: {$failed}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return Collection<int, PetComparison>
     */
    private function comparisons(): Collection
    {
        $reference = $this->option('comparison');

        if ($reference !== null && $reference !== '') {
            $id = PetComparison::parseReference($reference);

            return PetComparison::query()
                ->with(['lostPet.petable', 'foundPet.petable'])
                ->where('id', $id)
                ->get();
        }

        $limit = (int) $this->option('limit');

        return PetComparison::query()
            ->with(['lostPet.petable', 'foundPet.petable'])
            ->orderByDesc('updated_at')
            ->when($limit > 0, fn ($query) => $query->limit($limit))
            ->get();
    }
}
