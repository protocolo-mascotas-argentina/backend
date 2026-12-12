<?php

namespace App\Utils\Enums;

enum LocalNetworkInviteStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Expired = 'expired';
    case OptedOut = 'opted_out';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Accepted => 'Aceptada',
            self::Declined => 'Rechazada',
            self::Expired => 'Expirada',
            self::OptedOut => 'No quiere más invitaciones',
        };
    }
}
