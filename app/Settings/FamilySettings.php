<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Co-managers of a lost or found post: how many people may run the search
 * besides the account holding it, and how long an invitation link lives.
 */
class FamilySettings extends Settings
{
    /**
     * Co-managers allowed per post, not counting its holder. Pending
     * invitations take a seat until they are used, revoked or expire.
     */
    public int $maxCoManagers;

    /**
     * Hours an invitation link stays valid.
     */
    public int $invitationHours;

    public static function group(): string
    {
        return 'family';
    }
}
