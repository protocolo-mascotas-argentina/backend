<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class MatchingSettings extends Settings
{
    /**
     * Minimum comparison score required to create a PetComparison record
     * (the "creation gate"). Raising it produces fewer comparisons: fewer
     * false positives, but a higher risk of missing true positives.
     */
    public int $comparisonThreshold;

    /**
     * Minimum score required to surface a comparison as a match to users
     * (the "display gate"). Lowering it surfaces more matches: catches more
     * true positives, at the cost of more false positives.
     */
    public int $matchThreshold;

    /**
     * How long after `seen_at` a sighting still counts as urgent: inside this
     * window a match alerts the owner and is badged URGENTE.
     */
    public int $urgentSightingHours;

    /**
     * Best photo cosine similarity that lets a pair just below the match
     * threshold (down to 80% of it) alert anyway. Photos only escalate.
     */
    public float $photoEscalationScore;

    /**
     * Photo similarity runs the engines may start per day without apoyos.
     * Sightings and comparisons are capped apart so neither starves the other.
     */
    public int $sightingPhotoDailyCap;

    public int $comparisonPhotoDailyCap;

    /**
     * "Repaso caso por caso": photo similarity a post of another species must
     * reach to get a full slide anyway, in case its species was loaded wrong.
     */
    public float $rescueSpeciesScore;

    /**
     * The same for a post ruled out by sex, dates, distance or because it is
     * already closed. A sighting ruled out only by sex needs just the
     * showcase's photo floor: sex is easy to misread on a passing animal.
     */
    public float $rescueStrictScore;

    /**
     * While false, only moderators can open the review; owners get it once
     * this is switched on.
     */
    public bool $caseReviewForOwners;

    public static function group(): string
    {
        return 'matching';
    }
}
