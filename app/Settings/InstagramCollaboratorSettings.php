<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * How often gatherings are invited to share our Instagram posts, and when one
 * that never accepts (or whose account Meta refuses) is paused.
 */
class InstagramCollaboratorSettings extends Settings
{
    /**
     * Invitations per gathering in 24 hours; cases assigned to it skip this one.
     */
    public int $dailyCap;

    /**
     * Invitations per gathering in 7 days, assigned cases included.
     */
    public int $weeklyCap;

    /**
     * Invitations in a row left unaccepted after the last check that pause the gathering.
     */
    public int $pauseAfterUnaccepted;

    /**
     * Invitations in a row Meta refused that pause the gathering as an invalid account.
     */
    public int $pauseAfterRejected;

    public static function group(): string
    {
        return 'instagram_collaborators';
    }
}
