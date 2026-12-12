<?php

namespace App\Console\Commands;

use App\Services\ApiMonitor\ApiRequestRollup;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:rollup-api-requests {--day= : Rebuild one day (YYYY-MM-DD) instead of the pending ones}')]
#[Description('Fold raw API requests into the daily rollup kept after pruning')]
class RollupApiRequests extends Command
{
    public function handle(ApiRequestRollup $rollup): int
    {
        $day = $this->option('day');

        $days = is_string($day) && $day !== ''
            ? [CarbonImmutable::parse($day)->startOfDay()]
            : $rollup->pendingDays();

        foreach ($days as $date) {
            $rows = $rollup->rollup($date);
            $this->line("{$date->toDateString()}: {$rows} filas");
        }

        if ($days === []) {
            $this->info('Nada pendiente.');
        }

        return self::SUCCESS;
    }
}
