<?php

namespace App\Enums;

use App\Services\Renewal\RenewalEligibility;

/**
 * Whether a lost or found post can be renewed right now, as decided by
 * {@see RenewalEligibility}.
 */
enum RenewalVerdict: string
{
    case Renewable = 'renewable';
    case StillCurrent = 'still_current';
    case Reunited = 'reunited';

    public function allows(): bool
    {
        return $this === self::Renewable;
    }
}
