<?php

namespace App\Listeners;

use App\Events\PetSightingMatchDetected;
use App\Notifications\PotentialSightingFound;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the team about every urgent sighting match, one message each, so a
 * moderator can phone an owner who has no account.
 */
class NotifySightingMatchDetected implements ShouldQueue
{
    public function handle(PetSightingMatchDetected $event): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new PotentialSightingFound($event->petSightseeing));
        } catch (Exception $e) {
            logger()->error('Error enviando notificación Telegram de avistaje: '.$e->getMessage());
        }
    }
}
