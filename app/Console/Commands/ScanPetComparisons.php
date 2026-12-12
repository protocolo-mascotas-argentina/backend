<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPetComparisonsJob;
use Illuminate\Console\Command;

class ScanPetComparisons extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:scan-pet-comparisons {radius=60} {margin=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run scanner for pet comparisons';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $radius = (int) $this->argument('radius');
        $margin = (int) $this->argument('margin');

        ProcessPetComparisonsJob::dispatch($radius, $margin)
            ->onQueue('comparisons');

        $this->info("Job dispatched to `comparisons` queue [radius={$radius}, margin={$margin}]");
    }
}
