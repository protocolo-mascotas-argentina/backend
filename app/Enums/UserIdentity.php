<?php

namespace App\Enums;

/**
 * Who an account says it is, asked on the "contanos sobre vos" wall. It is a
 * self-declaration: internal only and it grants nothing.
 */
enum UserIdentity: string
{
    case Individual = 'individual';
    case Veterinary = 'veterinary';
    case PetShop = 'pet_shop';
    case Rescuer = 'rescuer';
    case Organization = 'organization';
    case Press = 'press';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Particular',
            self::Veterinary => 'Veterinaria',
            self::PetShop => 'Pet shop o peluquería',
            self::Rescuer => 'Refugio o rescatista independiente',
            self::Organization => 'ONG o municipio',
            self::Press => 'Medio o prensa',
            self::Other => 'Otro',
        };
    }

    /**
     * Identities asked for an organization name and contact, listed as leads
     * for the team and announced on the business Telegram chat.
     */
    public function isBusiness(): bool
    {
        return in_array($this, [self::Veterinary, self::PetShop, self::Rescuer, self::Organization], true);
    }

    /**
     * @return list<self>
     */
    public static function businesses(): array
    {
        return array_values(array_filter(self::cases(), fn (self $identity): bool => $identity->isBusiness()));
    }
}
