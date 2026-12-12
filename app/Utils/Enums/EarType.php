<?php

namespace App\Utils\Enums;

/**
 * Ear shape: one of the few traits a stranger can read from a distance and
 * repeat correctly over the phone.
 */
enum EarType: string
{
    case Erguidas = 'E';
    case Caidas = 'C';
    case Semierguidas = 'S';
    case Cortadas = 'X';
    case Peludas = 'P';

    public function label(): string
    {
        return match ($this) {
            self::Erguidas => 'Erguidas / paradas',
            self::Caidas => 'Caídas',
            self::Semierguidas => 'Semierguidas (quebradas)',
            self::Cortadas => 'Cortadas',
            self::Peludas => 'Muy peludas / con flecos',
        };
    }
}
