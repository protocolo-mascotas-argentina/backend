<?php

namespace App\Utils\Enums;

/**
 * Who started a network: staff from the admin panel, or the owner of a case
 * from their own post. Owner networks start in formation until staff approve.
 */
enum LocalNetworkOrigin: string
{
    case Admin = 'admin';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Equipo',
            self::Owner => 'Familia del caso',
        };
    }
}
