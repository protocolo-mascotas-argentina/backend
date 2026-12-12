<?php

namespace App\Listeners;

use App\Events\NewComparisonCommentCreated;
use App\Notifications\NewComparisonCommentCreated as NewComparisonCommentCreatedNotification;
use Exception;
use Illuminate\Support\Facades\Notification;

class NotifyNewComparisonComment
{
    /**
     * Handle the event.
     */
    public function handle(NewComparisonCommentCreated $event): void
    {
        logger()->info('New Comment Created on PetComparison '.$event->petComparison->id);

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new NewComparisonCommentCreatedNotification($event->comment, $event->petComparison));
        } catch (Exception $e) {
            logger()->error('Could not deliver Telegram notification for new comparison comment: '.$e->getMessage());
        }
    }
}
