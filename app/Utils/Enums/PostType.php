<?php

namespace App\Utils\Enums;

/**
 * The two families of post that carry their own pre-publication instructions:
 * someone looking for their pet, and someone holding a pet they found.
 */
enum PostType: string
{
    case LOST = 'lost';
    case FOUND = 'found';

    public function label(): string
    {
        return match ($this) {
            self::LOST => 'Perdidos',
            self::FOUND => 'Encontrados',
        };
    }
}
