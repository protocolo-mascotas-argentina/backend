<?php

namespace App\Enums;

/**
 * Who registered a shop: its own owner or manager, or the person who stuck
 * the calco there with their permission.
 */
enum CalcoVenueRegistrant: string
{
    case Owner = 'owner';
    case Difusor = 'difusor';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Responsable del local',
            self::Difusor => 'Quien pegó la calco',
        };
    }
}
