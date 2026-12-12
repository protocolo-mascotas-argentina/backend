<?php

namespace App\Enums;

use App\Services\Ownership\PostOwnershipTransfer;

/**
 * Who started a handover of a pet post to another account, as recorded by
 * {@see PostOwnershipTransfer}. Only the team can start one today; a helper
 * publishing on behalf of a family is meant to become another origin.
 */
enum PostOwnershipOfferOrigin: string
{
    /** Someone holding `transfer post ownership` from the post page. */
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Equipo',
        };
    }
}
