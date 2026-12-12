<?php

namespace App\Console\Commands;

use App\Jobs\CleanupPetComparisonsJob;
use Illuminate\Console\Command;

class CleanupPetComparisons extends Command
{
    protected $signature = 'app:cleanup-pet-comparisons';

    protected $description = 'Run cleanup for pet comparisons';

    public function handle(): void
    {
        CleanupPetComparisonsJob::dispatch()->onQueue('comparisons');
    }
}
