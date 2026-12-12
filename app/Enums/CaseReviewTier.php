<?php

namespace App\Enums;

/**
 * How a scanned post plays in "Repaso caso por caso".
 *
 * - {@see self::Kept}: the engine kept the pair (it is a live comparison or
 *   sighting). Full slide, waits for the viewer's decision.
 * - {@see self::Traits}: passed every strict filter but the physical traits
 *   scored below the comparison threshold. Full slide.
 * - {@see self::Rescued}: ruled out by species, sex, dates, distance or because
 *   it is closed, yet the photos look alike enough to deserve human eyes. Full
 *   slide, waits for a decision.
 * - {@see self::Urgent}: a fresh sighting ruled out by a strict filter other
 *   than species. Sightings are time critical, so it never fast-forwards.
 * - {@see self::Montage}: ruled out by a strict filter and the photos do not
 *   call for a second look. Plays in the fast-forward grid.
 */
enum CaseReviewTier: string
{
    case Kept = 'kept';
    case Traits = 'traits';
    case Rescued = 'rescued';
    case Urgent = 'urgent';
    case Montage = 'montage';

    public function needsDecision(): bool
    {
        return in_array($this, [self::Kept, self::Rescued, self::Urgent], true);
    }

    public function isFullSlide(): bool
    {
        return $this !== self::Montage;
    }

    /**
     * Within a post kind, the order full slides play in.
     */
    public function priority(): int
    {
        return match ($this) {
            self::Urgent => 0,
            self::Kept => 1,
            self::Rescued => 2,
            self::Traits => 3,
            self::Montage => 4,
        };
    }
}
