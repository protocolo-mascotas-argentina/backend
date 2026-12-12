<?php

namespace App\Utils\Enums;

/**
 * Origin of a post/pet record: submitted by a user on the platform, imported
 * from an external network (e.g. Instagram via the Apify scraper pipeline), or
 * pushed by a partner platform through MEIDAM-AR Intercambio (cases:write).
 */
enum Source: string
{
    case Internal = 'INTERNAL';
    case Instagram = 'INSTAGRAM';
    case Partner = 'PARTNER';

    public function isExternal(): bool
    {
        return $this !== self::Internal;
    }

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Interno',
            self::Instagram => 'Instagram',
            self::Partner => 'Plataforma aliada',
        };
    }
}
