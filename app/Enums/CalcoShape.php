<?php

namespace App\Enums;

/**
 * The outline the print shop cuts. Circles and rectangles get a cut-line file
 * drawn from the measures; a custom contour has to come with its own.
 */
enum CalcoShape: string
{
    case Circle = 'circle';
    case Rectangle = 'rectangle';
    case RoundedRectangle = 'rounded_rectangle';
    case Contour = 'contour';

    public function label(): string
    {
        return match ($this) {
            self::Circle => 'Circular',
            self::Rectangle => 'Rectangular',
            self::RoundedRectangle => 'Rectangular con esquinas redondeadas',
            self::Contour => 'Contorno personalizado',
        };
    }
}
