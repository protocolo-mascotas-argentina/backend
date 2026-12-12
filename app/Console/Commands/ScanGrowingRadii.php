<?php

namespace App\Console\Commands;

use App\Jobs\ScanGrowingRadiiJob;
use Illuminate\Console\Command;

class ScanGrowingRadii extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:scan-growing-radii';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Score the found and seen posts each lost pet\'s widening radius reached since yesterday';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        ScanGrowingRadiiJob::dispatch()->onQueue('comparisons');

        $this->info('Job dispatched to `comparisons` queue');
    }
}
