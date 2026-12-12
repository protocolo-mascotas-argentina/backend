<?php

namespace App\Enums;

/**
 * What one viewer did with one slide of their review.
 *
 * - {@see self::Seen}: it played on screen long enough (montage and ordinary
 *   discards count this way).
 * - {@see self::Discarded}: the viewer looked and agreed it is not their pet.
 * - {@see self::Spared}: the viewer set it aside for a deeper look.
 */
enum CaseReviewDecision: string
{
    case Seen = 'seen';
    case Discarded = 'discarded';
    case Spared = 'spared';
}
