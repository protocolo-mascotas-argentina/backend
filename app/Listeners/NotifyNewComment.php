<?php

namespace App\Listeners;

use App\Events\NewCommentCreated;
use App\Notifications\NewCommentCreated as NewCommentCreatedNotification;
use Exception;
use Illuminate\Support\Facades\Notification;

class NotifyNewComment
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(NewCommentCreated $event): void
    {
        logger()->info('New Comment Created on Pet '.$event->pet->id);

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new NewCommentCreatedNotification($event->comment, $event->pet));
        } catch (Exception $e) {
            logger()->error('Could not deliver Telegram notification for new comment: '.$e->getMessage());
        }
    }
}
