<?php

namespace App\Console\Commands\Background;

use App\Services\Velitas\NotifyDarkCases;
use Illuminate\Console\Command;

/**
 * Tells families whose last velita just burnt out. Runs every fifteen minutes.
 */
class NotifyDarkVelitas extends Command
{
    protected $signature = 'app:notify-dark-velitas';

    protected $description = 'Bell (and email, when paid) the families of cases whose last velita burnt out';

    public function handle(NotifyDarkCases $notifier): int
    {
        $this->info('Casos que se quedaron sin velitas: '.$notifier->handle().'.');

        return self::SUCCESS;
    }
}
