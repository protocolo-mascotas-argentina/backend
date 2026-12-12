<?php

namespace App\Console\Commands\Support;

use App\Models\Pet;
use App\Services\Links\PostLinkService;
use Illuminate\Console\Command;

/**
 * Maintenance for the external links of a single case: canonical urls, platform
 * backfill, safety verdict re-run and duplicate folding. Same routine the
 * "Reparar enlaces" button on the ficha calls.
 */
class FixPostLinks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-post-links
        {pet : MMN (pet id) of the case}
        {--force : Also re-judge links a moderator already reviewed}
        {--dry-run : Report what would change without writing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Normalize, reclassify and de-duplicate the external links of one post';

    public function handle(PostLinkService $postLinks): int
    {
        $pet = Pet::query()->find((int) $this->argument('pet'));

        if ($pet === null) {
            $this->error("No existe la mascota MMN {$this->argument('pet')}.");

            return self::FAILURE;
        }

        $post = $pet->getCasePost();

        if ($post === null) {
            $this->error("MMN {$pet->id} no tiene publicación asociada.");

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        $report = $postLinks->repair($post, (bool) $this->option('force'), $dryRun);

        if ($report === []) {
            $this->info("MMN {$pet->id} no tiene enlaces externos.");

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'URL', 'Estado', 'Cambios'],
            array_map(fn (array $row) => [
                $row['id'],
                $row['url'],
                $row['status'],
                $row['actions'] === [] ? 'sin cambios' : implode(', ', $row['actions']),
            ], $report)
        );

        $changed = count(array_filter($report, fn (array $row) => $row['actions'] !== []));

        $this->info($dryRun
            ? "Simulación: {$changed} de ".count($report).' enlaces cambiarían.'
            : "Listo: {$changed} de ".count($report).' enlaces actualizados.');

        return self::SUCCESS;
    }
}
