<?php

namespace App\Enums;

/**
 * Where on the animal a distinctive feature sits.
 */
enum PetFeatureRegion: string
{
    case Head = 'cabeza';
    case Body = 'cuerpo';
    case Legs = 'patas';
    case Tail = 'cola';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Head => 'Cabeza',
            self::Body => 'Cuerpo',
            self::Legs => 'Patas',
            self::Tail => 'Cola',
            self::Other => 'Otro',
        };
    }
}
