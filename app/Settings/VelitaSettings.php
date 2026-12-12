<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Velitas: the family of a lost or found post lights one to say "we're still
 * searching". Each burns for a while, each person may add another after a
 * cooldown, and lighting moves the case up the wall at most once per window.
 */
class VelitaSettings extends Settings
{
    /**
     * Off at deploy; staff switch it on once the copy and the animation are reviewed.
     */
    public bool $enabled;

    /**
     * Hours a velita stays lit.
     */
    public int $burnHours;

    /**
     * Hours a person waits before adding another velita to the same post.
     */
    public int $cooldownHours;

    /**
     * Minimum hours between two wall bumps of the same post, whoever lights.
     */
    public int $bumpHours;

    /**
     * Off at deploy. On, phones passing a case hand to hand light network
     * velitas (mm-mobile docs/spread.md): each new carrier that qualifies
     * lights one, and enough of them move the case up the wall, apart from
     * the family's own bumps.
     */
    public bool $networkEnabled;

    /**
     * New network velitas since the last network bump that move the case up again.
     */
    public int $networkThreshold;

    /**
     * Minimum hours between two network bumps of the same post.
     */
    public int $networkBumpHours;

    /**
     * Hours a network velita stays lit.
     */
    public int $networkBurnHours;

    public static function group(): string
    {
        return 'velitas';
    }
}
