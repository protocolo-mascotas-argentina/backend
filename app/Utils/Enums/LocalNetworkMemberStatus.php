<?php

namespace App\Utils\Enums;

/**
 * A member who joined without a verified email stays pending until they verify.
 */
enum LocalNetworkMemberStatus: string
{
    case Pending = 'pending';
    case Active = 'active';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de verificar email',
            self::Active => 'Activo',
        };
    }
}
