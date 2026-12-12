<?php

namespace App\Console\Commands\Sponsors;

use App\Models\SponsorContract;
use App\Services\Sponsors\ContractLifecycle;
use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Console\Command;

/**
 * Keeps stored contract statuses in step with their dates.
 *
 * Eligibility queries are date-aware on their own, so a missed run can never
 * serve expired inventory: this only keeps the administrative view honest.
 */
class RefreshSponsorContracts extends Command
{
    protected $signature = 'app:refresh-sponsor-contracts';

    protected $description = 'Activate scheduled sponsorship contracts and expire the ones whose period ended';

    public function handle(ContractLifecycle $lifecycle): int
    {
        $activated = 0;
        $expired = 0;

        SponsorContract::query()
            ->where('status', SponsorContractStatus::Scheduled)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->each(function (SponsorContract $contract) use ($lifecycle, &$activated): void {
                if (! $lifecycle->canActivate($contract)) {
                    return;
                }

                $lifecycle->activate($contract);
                $activated++;
            });

        SponsorContract::query()
            ->whereIn('status', [SponsorContractStatus::Scheduled, SponsorContractStatus::Active, SponsorContractStatus::Suspended])
            ->where('ends_at', '<=', now())
            ->each(function (SponsorContract $contract) use ($lifecycle, &$expired): void {
                $lifecycle->expire($contract);
                $expired++;
            });

        $this->info("Sponsorship contracts activated: {$activated}, expired: {$expired}");

        return self::SUCCESS;
    }
}
