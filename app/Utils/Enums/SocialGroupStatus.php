<?php

namespace App\Utils\Enums;

enum SocialGroupStatus: string
{
    case ACTIVE = 'A';
    case HIDDEN = 'H';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Activo',
            self::HIDDEN => 'Oculto',
        };
    }
}
