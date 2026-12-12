<?php

namespace App\Utils\Enums;

enum LocalNetworkMemberRole: string
{
    case Initiator = 'initiator';
    case Coordinator = 'coordinator';
    case Moderator = 'moderator';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Initiator => 'Impulsor/a',
            self::Coordinator => 'Coordinador/a',
            self::Moderator => 'Moderador/a',
            self::Member => 'Integrante',
        };
    }
}
