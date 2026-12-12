<?php

namespace App\Listeners;

use App\Events\PetReunited;
use App\Notifications\PetReunitedNotification;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyReunion implements ShouldQueue
{
    public function handle(PetReunited $event): void
    {
        logger()->info('Pet reunited: '.$event->reunitedPet->token);

        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new PetReunitedNotification($event->reunitedPet, $event->pet, $event->user, $event->posts));
        } catch (Exception $e) {
            logger()->error('Error enviando notificación Telegram de reencuentro: '.$e->getMessage());
        }
    }
}
