<?php

namespace App\Utils\Enums;

enum SponsorCategory: string
{
    case Veterinary = 'veterinary';
    case PetShop = 'pet_shop';
    case Grooming = 'grooming';
    case PetCare = 'pet_care';
    case PetTransport = 'pet_transport';
    case Nonprofit = 'nonprofit';
    case Municipality = 'municipality';
    case Brand = 'brand';
    case Other = 'other';

    public function label(): string
    {
        return __('sponsors.category.'.$this->value);
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
