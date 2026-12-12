<?php

namespace App\Enums;

enum CalcoVenueType: string
{
    case Veterinary = 'veterinaria';
    case PetShop = 'petshop';
    case PetFriendly = 'pet_friendly';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Veterinary => 'Veterinaria',
            self::PetShop => 'Petshop',
            self::PetFriendly => 'Local pet friendly',
            self::Other => 'Otro',
        };
    }
}
