<?php

namespace App\Console\Commands;

use App\Services\MobileApp\AppStatsDashboard;
use Illuminate\Console\Command;

/**
 * Raw usage reports from the app are kept 13 months (mm-mobile
 * docs/stats.md); older ones are summed into weekly figures per province and
 * deleted.
 */
class RollupAppStats extends Command
{
    protected $signature = 'app:rollup-app-stats';

    protected $description = 'Resume en semanas y borra las estadísticas de la app de hace más de 13 meses';

    public function handle(AppStatsDashboard $stats): int
    {
        $this->info($stats->rollup(now()->subMonths(13)->startOfWeek()).' semanas resumidas.');

        return self::SUCCESS;
    }
}
