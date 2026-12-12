<?php

namespace App\Enums;

/**
 * Which of our searches put the case in front of the person who attached the
 * social post. Read from their own search on the server, never from the client.
 */
enum SocialLeadSignal: string
{
    case Buscador = 'buscador';
    case Photo = 'foto';

    public function label(): string
    {
        return match ($this) {
            self::Buscador => 'Buscador',
            self::Photo => 'Foto parecida',
        };
    }
}
