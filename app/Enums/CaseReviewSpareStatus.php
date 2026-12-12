<?php

namespace App\Enums;

/**
 * - {@see self::Open}: waiting for moderation.
 * - {@see self::Promoted}: a moderator turned it into a comparison or sighting.
 * - {@see self::Dismissed}: a moderator looked and closed it.
 */
enum CaseReviewSpareStatus: string
{
    case Open = 'open';
    case Promoted = 'promoted';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abiertos',
            self::Promoted => 'Pasados a posible coincidencia',
            self::Dismissed => 'Cerrados',
        };
    }
}
