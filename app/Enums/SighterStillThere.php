<?php

namespace App\Enums;

/**
 * Whether the animal is still where the sighter saw it.
 */
enum SighterStillThere: string
{
    case Yes = 'yes';
    case No = 'no';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Sigue ahí',
            self::No => 'Ya no está',
            self::Unknown => 'No sabe',
        };
    }
}
