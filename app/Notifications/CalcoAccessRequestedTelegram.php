<?php

namespace App\Notifications;

use App\Models\CalcoAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Someone asked for the calco print files: the team hears about it so the
 * request doesn't sit unreviewed.
 */
class CalcoAccessRequestedTelegram extends Notification
{
    use Queueable;

    public function __construct(private CalcoAccessRequest $request) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $request = $this->request;

        return TelegramMessage::create()
            ->line('🏷️ *Pedido de archivos de calcos*')
            ->line('Cuenta: '.$request->user->email)
            ->line('Modelos: '.$request->requestedModels()->pluck('name')->implode(', '))
            ->line('Cantidad estimada: '.$request->quantity)
            ->line('Dónde: '.$request->city.', '.$request->province)
            ->line('Para: '.$request->placementCases()->map->label()->implode(' · '))
            ->line('Imprenta: '.($request->print_shop ?: '—'))
            ->line('Revisar en el panel: /admin/calcos/solicitudes');
    }
}
