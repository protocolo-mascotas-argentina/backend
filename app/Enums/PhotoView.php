<?php

namespace App\Enums;

/**
 * The angle a pet photo was taken from. Recorded next to each photo embedding so
 * photo similarity can later be weighed by angle (face vs face beats face vs
 * back), without the labels gating the comparison today.
 */
enum PhotoView: string
{
    case Face = 'face';
    case Side = 'side';
    case Back = 'back';
    case Top = 'top';
    case Belly = 'belly';
    case Partial = 'partial';

    public function label(): string
    {
        return match ($this) {
            self::Face => 'Cara / frente',
            self::Side => 'Perfil / cuerpo entero',
            self::Back => 'De espaldas',
            self::Top => 'Desde arriba',
            self::Belly => 'Panza',
            self::Partial => 'Parcial / recortada',
        };
    }
}
