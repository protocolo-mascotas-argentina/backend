<?php

namespace App\Notifications;

use App\Models\User;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class ContactUnlockCapReachedTelegram extends Notification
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
            ->line('🔐 *Tope de datos de contacto alcanzado*')
            ->line('👤 *Cuenta:* '.TelegramMarkdown::escape($this->user->name.' (#'.$this->user->id.')'))
            ->line('Quiso ver los datos de más coincidencias de las permitidas. Puede seguir escribiendo por mensajes.')
            ->button('Revisar', route('admin.users.show', $this->user));
    }
}
