<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPetSightseeingsJob;
use Illuminate\Console\Command;

class ScanPetSightseeings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:scan-pet-sightseeings {radius=60} {margin=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run scanner for pet sightseeings';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $radius = (int) $this->argument('radius');
        $margin = (int) $this->argument('margin');

        ProcessPetSightseeingsJob::dispatch($radius, $margin)
            ->onQueue('sightseeings');

        $this->info("Job dispatched to `sightseeings` queue [radius={$radius}, margin={$margin}]");
    }
}
