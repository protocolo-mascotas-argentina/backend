<?php

namespace App\Utils\Enums;

enum Gender: string
{
    case MALE = 'M';
    case FEMALE = 'F';
    case UNDETERMINED = 'U';

    public function label(): string
    {
        return match ($this) {
            self::MALE => 'Macho',
            self::FEMALE => 'Hembra',
            self::UNDETERMINED => 'Sin determinar',
        };
    }
}
