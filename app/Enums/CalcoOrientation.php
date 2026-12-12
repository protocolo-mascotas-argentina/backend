<?php

namespace App\Enums;

/**
 * Whether the calco is read from the printed side or, stuck inside a window,
 * through the glass, which needs the artwork flipped.
 */
enum CalcoOrientation: string
{
    case Normal = 'normal';
    case Mirrored = 'mirrored';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Lectura directa (exterior)',
            self::Mirrored => 'Espejada (interior de vidriera)',
        };
    }
}
