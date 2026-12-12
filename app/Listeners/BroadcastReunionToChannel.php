<?php

namespace App\Listeners;

use App\Events\PetReunited;
use App\Notifications\BroadcastReunion;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class BroadcastReunionToChannel implements ShouldQueue
{
    public function handle(PetReunited $event): void
    {
        $chatId = config('services.telegram-bot-api.channel_chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new BroadcastReunion($event->reunitedPet, $event->pet, $event->posts));
        } catch (Exception $e) {
            logger()->error('Error enviando difusión Telegram de reencuentro: '.$e->getMessage());
        }
    }
}
