<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearPetsStatsCache extends Command
{
    protected $signature = 'cache:clear-pets-stats';

    protected $description = 'Clear the cached pets statistics (total count and assigned count)';

    public function handle(): int
    {
        Cache::forget('admin.pets.total_count');
        Cache::forget('admin.pets.assigned_count');

        $this->info('Pets statistics cache cleared successfully.');

        return self::SUCCESS;
    }
}
