<?php

namespace App\Listeners;

use App\Events\PetSupportAdded;
use App\Notifications\BroadcastPetSupport;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class BroadcastSupportToChannel implements ShouldQueue
{
    public function handle(PetSupportAdded $event): void
    {
        $chatId = config('services.telegram-bot-api.channel_chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new BroadcastPetSupport(
                    $event->post,
                    $event->supporter,
                    $event->supportsCount,
                    $event->message,
                ));
        } catch (Exception $e) {
            logger()->error('Error enviando difusión Telegram del apoyo solidario: '.$e->getMessage());
        }
    }
}
