<?php

namespace App\Enums;

/**
 * Where a sighting sent from the phone app stands in the review window.
 */
enum SightingReview: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** From a phone linked to a qualifying account: never waited (AppSightingTrust). */
    case Trusted = 'trusted';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Por revisar',
            self::Approved => 'Aprobado',
            self::Rejected => 'Rechazado',
            self::Trusted => 'Con cuenta, sin revisión',
        };
    }

    /**
     * daisyUI badge tone used across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'dui-badge-warning',
            self::Approved => 'dui-badge-success',
            self::Rejected => 'dui-badge-error',
            self::Trusted => 'dui-badge-info',
        };
    }
}
