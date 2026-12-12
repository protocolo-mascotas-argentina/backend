<?php

namespace App\Services\Process\Geo;

use App\Models\LostPet;
use Carbon\CarbonInterface;

/**
 * Determine the radius in Km based on Lost Pet post details.
 */
class RadiusCalc
{
    const MAX_RADUIS = 1500;

    /**
     * @param  CarbonInterface|null  $at  the moment to size the search for; now by default
     */
    public function determine(LostPet $lostPet, int $defaultRadius, ?CarbonInterface $at = null)
    {
        $months = $lostPet->lost_at->diffInMonths($at);
        $radius = intval((($months * 2) + 1) * $defaultRadius);

        if ($radius < $defaultRadius) {
            return $defaultRadius;
        }

        if ($radius > self::MAX_RADUIS) {
            return self::MAX_RADUIS;
        }

        return $radius;
    }
}
