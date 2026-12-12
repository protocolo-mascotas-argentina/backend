<?php

namespace App\Enums;

/**
 * Where a push stands. Capped pushes are recorded so the panel can show how
 * often the hourly cap bites; they never reach a device.
 */
enum PushDeliveryStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
    case Capped = 'capped';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'En cola',
            self::Sent => 'Enviado',
            self::Failed => 'Falló',
            self::Capped => 'Frenado por el tope',
        };
    }

    /**
     * Statuses that count against the hourly cap.
     *
     * @return array<int, self>
     */
    public static function countedForCap(): array
    {
        return [self::Queued, self::Sent, self::Failed];
    }
}
