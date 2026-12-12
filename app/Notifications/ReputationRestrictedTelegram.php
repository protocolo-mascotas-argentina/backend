<?php

namespace App\Notifications;

use App\Models\User;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class ReputationRestrictedTelegram extends Notification
{
    use Queueable;

    public function __construct(public User $user) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        return TelegramMessage::create()
            ->line('⚠️ *Cuenta con restricciones*')
            ->line('👤 *Cuenta:* '.TelegramMarkdown::escape($this->user->name.' (#'.$this->user->id.')'))
            ->line('Su reputación bajó al nivel de restricción. Está cerca de un baneo: conviene revisarla.')
            ->button('Revisar', route('admin.reputation.show', $this->user));
    }
}
