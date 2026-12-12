<?php

namespace App\Console\Commands\Background;

use App\Jobs\CalculateVotesBalancesJob;
use Illuminate\Console\Command;

class CalculateVotesBalances extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:calculate-votes-balances';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate votes balance for pet comparisons';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        CalculateVotesBalancesJob::dispatch()->onQueue('comparisons');
    }
}
