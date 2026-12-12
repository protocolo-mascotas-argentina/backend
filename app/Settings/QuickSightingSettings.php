<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The page a sighter lands on after a quick sighting: what is happening with
 * the report and which lost pets look like the animal they saw.
 */
class QuickSightingSettings extends Settings
{
    /**
     * Off at deploy: the old follow-up page stays until staff switch the new
     * one on, so the funnel has a baseline to compare against.
     */
    public bool $liveFollowupV2;

    /**
     * Minutes without a processed report before the page admits the delay
     * and the team is pinged.
     */
    public int $delayMinutes;

    public static function group(): string
    {
        return 'quick_sighting';
    }
}
