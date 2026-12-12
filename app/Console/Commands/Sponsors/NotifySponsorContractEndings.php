<?php

namespace App\Console\Commands\Sponsors;

use App\Models\SponsorContract;
use App\Notifications\SponsorContractEnding;
use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Renewal runway: the team is told 30 and 7 days before a contract ends.
 */
class NotifySponsorContractEndings extends Command
{
    protected $signature = 'app:notify-sponsor-contract-endings';

    protected $description = 'Alert administrators about sponsorship contracts ending soon';

    public function handle(): int
    {
        $chatId = config('services.telegram-bot-api.business_chat_id')
            ?: config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            $this->warn('No Telegram chat configured; skipping sponsorship ending alerts.');

            return self::SUCCESS;
        }

        $notified = 0;

        foreach ((array) config('sponsors.ending_alert_days', []) as $days) {
            $contracts = SponsorContract::query()
                ->with('sponsor')
                ->whereIn('status', [SponsorContractStatus::Active, SponsorContractStatus::Scheduled])
                ->whereBetween('ends_at', [
                    now()->addDays((int) $days)->startOfDay(),
                    now()->addDays((int) $days)->endOfDay(),
                ])
                ->get();

            foreach ($contracts as $contract) {
                Notification::route('telegram', $chatId)
                    ->notify(new SponsorContractEnding($contract, (int) $days));

                $notified++;
            }
        }

        $this->info("Sponsorship ending alerts sent: {$notified}");

        return self::SUCCESS;
    }
}
