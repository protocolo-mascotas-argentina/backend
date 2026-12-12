<?php

namespace App\Utils\Enums;

enum SocialGroupCandidateStatus: string
{
    case PENDING = 'P';
    case APPROVED = 'A';
    case REJECTED = 'R';
    case SKIPPED = 'S';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendiente',
            self::APPROVED => 'Aprobado',
            self::REJECTED => 'Rechazado',
            self::SKIPPED => 'Descartado',
        };
    }

    /**
     * Statuses that permanently exclude a url from future AI discoveries.
     */
    public function isResolved(): bool
    {
        return $this !== self::PENDING;
    }
}
