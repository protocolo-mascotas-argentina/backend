<?php

namespace App\Utils\Enums;

/**
 * Where a group of the outreach plan stands for the family: still to post,
 * already posted, or ruled out by the family itself.
 */
enum OutreachTargetStatus: string
{
    case PENDING = 'P';
    case PUBLISHED = 'D';
    case SKIPPED = 'S';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendiente',
            self::PUBLISHED => 'Publicado',
            self::SKIPPED => 'No aplica',
        };
    }
}
