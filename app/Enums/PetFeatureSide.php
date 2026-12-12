<?php

namespace App\Enums;

/**
 * Side of a distinctive feature, always from the animal's own point of view.
 * Photos are often mirrored, so a mismatch only weakens a match.
 */
enum PetFeatureSide: string
{
    case Left = 'izquierda';
    case Right = 'derecha';
    case Both = 'ambos';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'Izquierda',
            self::Right => 'Derecha',
            self::Both => 'Ambos lados',
        };
    }
}
