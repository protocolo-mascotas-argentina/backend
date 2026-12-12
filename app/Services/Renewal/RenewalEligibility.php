<?php

namespace App\Services\Renewal;

use App\Enums\RenewalVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Utils\Enums\PostStatus;

/**
 * The one rule for whether a post may be renewed: not once its pet is home,
 * and not while it still has more than {@see self::CURRENT_DAYS} days to run.
 * Shared by the renew button, the auto-renewal on login and the velitas.
 */
class RenewalEligibility
{
    /**
     * A post with more days than this left is still current and is not renewed.
     */
    public const CURRENT_DAYS = 12;

    public function verdict(LostPet|FoundPet $post): RenewalVerdict
    {
        if ($post->status === PostStatus::REUNITED->value) {
            return RenewalVerdict::Reunited;
        }

        if ($post->expires_at !== null && now()->diffInDays($post->expires_at, false) > self::CURRENT_DAYS) {
            return RenewalVerdict::StillCurrent;
        }

        return RenewalVerdict::Renewable;
    }
}
