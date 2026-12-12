<?php

namespace App\Enums;

/**
 * How deep the blade goes: through the vinyl only, leaving the calco on its
 * backing sheet, or through both.
 */
enum CalcoCut: string
{
    case KissCut = 'kiss_cut';
    case ThroughCut = 'through_cut';

    public function label(): string
    {
        return match ($this) {
            self::KissCut => 'Medio corte sobre liner cuadrado',
            self::ThroughCut => 'Troquelado completo',
        };
    }
}
