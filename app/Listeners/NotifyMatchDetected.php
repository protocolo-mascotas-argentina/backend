<?php

namespace App\Listeners;

use App\Events\PetMatchDetected;
use App\Notifications\PotentialMatchFound;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyMatchDetected implements ShouldQueue
{
    public function handle(PetMatchDetected $event): void
    {
        logger()->info('Potential match detected: comparison '.$event->petComparison->id);

        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new PotentialMatchFound($event->petComparison));
        } catch (Exception $e) {
            logger()->error('Error enviando notificación Telegram de coincidencia: '.$e->getMessage());
        }
    }
}
