<?php

namespace App\Enums;

/**
 * Where someone plans to stick the calcos they print, asked on the request so
 * the team can see where they end up.
 */
enum CalcoPlacement: string
{
    case Veterinary = 'veterinaria';
    case PetShop = 'petshop';
    case Business = 'comercio';
    case Car = 'auto';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Veterinary => 'Veterinarias',
            self::PetShop => 'Petshops',
            self::Business => 'Otros comercios',
            self::Car => 'Autos',
            self::Other => 'Otro lugar',
        };
    }
}
