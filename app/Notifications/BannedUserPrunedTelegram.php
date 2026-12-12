<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * A banned account was deleted for good.
 */
class BannedUserPrunedTelegram extends Notification
{
    use Queueable;

    /**
     * @param  array{user_id: int, email: string, ban_reason: ?string, posts_deleted: int, outcome: string, pruned_by: ?string}  $summary
     */
    public function __construct(private array $summary) {}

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
            ->line('🗑️ *Usuario bloqueado eliminado*')
            ->line('Cuenta #'.$this->summary['user_id'].' · '.$this->summary['email'])
            ->line('Motivo del bloqueo: '.($this->summary['ban_reason'] ?: '—'))
            ->line('Publicaciones eliminadas: '.$this->summary['posts_deleted'])
            ->line('Resultado: '.$this->summary['outcome'])
            ->line('Por: '.($this->summary['pruned_by'] ?: 'consola'));
    }
}
