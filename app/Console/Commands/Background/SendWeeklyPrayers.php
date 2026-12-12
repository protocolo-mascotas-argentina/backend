<?php

namespace App\Console\Commands\Background;

use App\Notifications\WeeklyPrayersBroadcast;
use App\Services\Prayers\PrayersListQuery;
use App\Services\Prayers\PrayersListTextBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendWeeklyPrayers extends Command
{
    protected $signature = 'app:send-weekly-prayers';

    protected $description = 'Broadcast the weekly Sunday prayers list to the community Telegram channel';

    public function handle(PrayersListQuery $query, PrayersListTextBuilder $textBuilder): int
    {
        $chatId = config('services.telegram-bot-api.channel_chat_id');

        if (! $chatId) {
            $this->warn('No Telegram community channel configured (channel_chat_id). Skipping.');

            return self::SUCCESS;
        }

        $pets = $query->activeOptedIn();

        if ($pets->isEmpty()) {
            $this->info('No pets opted in for prayers. Skipping broadcast.');

            return self::SUCCESS;
        }

        $prayersText = $textBuilder->build($pets);

        Notification::route('telegram', $chatId)
            ->notify(new WeeklyPrayersBroadcast($prayersText));

        $this->info("Weekly prayers broadcast sent for {$pets->count()} pets.");

        return self::SUCCESS;
    }
}
