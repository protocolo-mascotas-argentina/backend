<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The "contanos sobre vos" wall shown to accounts that have not posted. Kept
 * at runtime so it can be paused or retuned without a deploy.
 */
class IntakeSettings extends Settings
{
    public bool $enabled;

    /**
     * Days after sign-up before an account without posts is asked.
     */
    public int $graceDays;

    /**
     * Days after sign-up before an account that only reported sightings
     * (seen posts or quick sightings) is asked.
     */
    public int $sightingGraceDays;

    /**
     * How long one "más tarde" keeps the wall away.
     */
    public int $snoozeDays;

    /**
     * After this many "más tarde" the button goes away and only answering lets them through.
     */
    public int $maxSnoozes;

    public static function group(): string
    {
        return 'intake';
    }
}
