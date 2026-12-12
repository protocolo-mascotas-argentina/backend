<?php

namespace App\Enums;

/**
 * What the case's family answered after looking at a social post.
 */
enum SocialLeadVerdict: string
{
    case Checked = 'revisada';
    case NotIt = 'no_es';

    public function label(): string
    {
        return match ($this) {
            self::Checked => 'Ya la revisaron',
            self::NotIt => 'No es',
        };
    }
}
