<?php

namespace App\Listeners;

use App\Notifications\NewUserRegistered;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Notification;

class NotifyUserRegistration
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
    public function handle(Registered $event): void
    {
        logger()->info('New User Registered');

        activity()
            ->causedBy(auth()->user())
            ->performedOn($event->user)
            ->withProperties(['type' => 'info'])
            ->log('se registró en la plataforma');

        Notification::route('telegram', config('services.telegram-bot-api.chat_id'))->notify(new NewUserRegistered($event->user));
    }
}
