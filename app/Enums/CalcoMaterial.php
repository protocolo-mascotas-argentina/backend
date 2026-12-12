<?php

namespace App\Enums;

/**
 * The sheet the calco is printed on.
 */
enum CalcoMaterial: string
{
    case WhiteVinyl = 'white_vinyl';
    case ClearVinyl = 'clear_vinyl';
    case PerforatedVinyl = 'perforated_vinyl';
    case Paper = 'paper';

    public function label(): string
    {
        return match ($this) {
            self::WhiteVinyl => 'Vinilo blanco',
            self::ClearVinyl => 'Vinilo transparente',
            self::PerforatedVinyl => 'Vinilo microperforado',
            self::Paper => 'Papel autoadhesivo',
        };
    }
}
