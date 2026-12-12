<?php

namespace App\Console\Commands\External;

use App\Jobs\External\ImportApifyRunJob;
use App\Services\Apify\ApifyClient;
use Illuminate\Console\Command;

/**
 * Manually (re)triggers the Apify Instagram import for a given run — the same
 * pipeline the webhook fires — for replaying a run that failed or was missed.
 * Resolves the run's default dataset id from the Apify API unless one is passed.
 */
class ImportApifyRunCommand extends Command
{
    protected $signature = 'app:import-apify {run : The Apify run id to (re)import} {--dataset= : Skip run lookup and import this dataset id directly}';

    protected $description = 'Re-dispatch the Apify Instagram import for a run';

    public function handle(ApifyClient $apify): int
    {
        $runId = (string) $this->argument('run');
        $datasetId = (string) ($this->option('dataset') ?? '');

        if ($datasetId === '') {
            $this->info("Resolving dataset for run {$runId}…");
            $datasetId = $apify->runDatasetId($runId);
        }

        ImportApifyRunJob::dispatch($datasetId, $runId);

        $this->info("Import dispatched (run={$runId}, dataset={$datasetId}).");

        return self::SUCCESS;
    }
}
