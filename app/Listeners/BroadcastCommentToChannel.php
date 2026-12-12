<?php

namespace App\Listeners;

use App\Events\NewCommentCreated;
use App\Notifications\BroadcastCommentPost;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class BroadcastCommentToChannel implements ShouldQueue
{
    public function handle(NewCommentCreated $event): void
    {
        $chatId = config('services.telegram-bot-api.channel_chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new BroadcastCommentPost($event->comment, $event->pet));
        } catch (Exception $e) {
            logger()->error('Error enviando difusión Telegram del comentario: '.$e->getMessage());
        }
    }
}
