<?php

namespace App\Listeners;

use App\Events\AdCreated;
use App\Notifications\NewAdCreated;
use Exception;
use Illuminate\Support\Facades\Notification;

class NotifyAdCreated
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
    public function handle(AdCreated $event): void
    {
        logger()->info('New Ad Created');

        activity()
            ->causedBy($event->ad->sponsor)
            ->performedOn($event->ad)
            ->withProperties(['type' => 'info'])
            ->log('creó publicidad');

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))->notify(new NewAdCreated($event->ad));
        } catch (Exception $e) {
            logger()->error('Could not deliver Telegram message while storing ad created: '.$e->getMessage());
        }
    }
}
