<?php

namespace App\Enums;

/**
 * The protective film laid over the print.
 */
enum CalcoLamination: string
{
    case Matte = 'matte';
    case Gloss = 'gloss';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Matte => 'Laminado mate',
            self::Gloss => 'Laminado brillante',
            self::None => 'Sin laminar',
        };
    }
}
