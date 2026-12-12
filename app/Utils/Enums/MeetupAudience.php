<?php

namespace App\Utils\Enums;

/**
 * Who a charla is aimed at. Only a badge and a list filter: it does not gate
 * who may sign up.
 */
enum MeetupAudience: string
{
    case Rescuers = 'rescuers';
    case Transit = 'transit';
    case Volunteers = 'volunteers';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Rescuers => 'Rescatistas',
            self::Transit => 'Tránsitos',
            self::Volunteers => 'Voluntarios',
            self::General => 'Público general',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
