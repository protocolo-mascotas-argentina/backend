<?php

namespace App\Listeners;

use App\Events\PosterGenerated;
use App\Notifications\NewPosterGenerated;
use Exception;
use Illuminate\Support\Facades\Notification;

class NotifyPosterGenerated
{
    public function handle(PosterGenerated $event): void
    {
        $poster = $event->posterImage;

        try {
            $chatId = config('services.telegram-bot-api.chat_id');

            if (! $chatId) {
                return;
            }

            Notification::route('telegram', $chatId)
                ->notify(new NewPosterGenerated($poster));

            $poster->forceFill(['notified_at' => now()])->save();
        } catch (Exception $e) {
            logger()->error('Error enviando notificación Telegram de cartel generado: '.$e->getMessage(), [
                'poster_image_id' => $poster->id,
            ]);
        }
    }
}
