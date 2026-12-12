<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Reputation\ReputationLedger;
use Illuminate\Console\Command;

/**
 * Syncs every account's automatic reputation events with the rows that prove
 * them and recalculates the levels. Safe to run again: events are keyed by
 * their source row. Runs nightly, which also lets old signals fade out. Run
 * with --silent the first time so the backfill rings no bells.
 */
class RebuildReputation extends Command
{
    protected $signature = 'app:rebuild-reputation
        {--user= : Only this account id}
        {--silent : Recalculate without bells, emails or alerts}';

    protected $description = 'Sync automatic reputation events from their sources and recalculate levels';

    public function handle(ReputationLedger $ledger): int
    {
        $notify = ! $this->option('silent');
        $processed = 0;

        User::query()
            ->whereNull('anonymized_at')
            ->when($this->option('user'), fn ($query, $id) => $query->whereKey($id))
            ->select('id')
            ->chunkById(500, function ($users) use ($ledger, $notify, &$processed): void {
                $ledger->rebuild($users->pluck('id')->all(), $notify);
                $processed += $users->count();
            });

        $this->info("Reputación recalculada para {$processed} cuentas.");

        return self::SUCCESS;
    }
}
