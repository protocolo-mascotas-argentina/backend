<?php

namespace App\Utils\Enums;

enum MatchCaseRole: string
{
    case Lost = 'lost';
    case Found = 'found';

    public function label(): string
    {
        return match ($this) {
            self::Lost => 'Familia que busca',
            self::Found => 'Quien la tiene en tránsito',
        };
    }

    /**
     * How the team refers to this side when writing to it: "WhatsApp a la
     * familia que busca", "WhatsApp a quien la tiene en tránsito".
     */
    public function outreachLabel(): string
    {
        return match ($this) {
            self::Lost => 'la familia que busca',
            self::Found => 'quien la tiene en tránsito',
        };
    }

    public function counterpart(): self
    {
        return $this === self::Lost ? self::Found : self::Lost;
    }
}
