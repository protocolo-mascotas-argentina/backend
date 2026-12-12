<?php

namespace App\Utils\Enums;

enum LocalNetworkStatus: string
{
    case Forming = 'F';
    case Active = 'A';
    case Paused = 'P';
    case Closed = 'C';

    public function label(): string
    {
        return match ($this) {
            self::Forming => 'En formación',
            self::Active => 'Activa',
            self::Paused => 'En pausa',
            self::Closed => 'Cerrada',
        };
    }
}
