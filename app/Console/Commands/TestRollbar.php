<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestRollbar extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-rollbar';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Rollbar Logging';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        \Log::debug('Test Rollbar OK');
    }
}
