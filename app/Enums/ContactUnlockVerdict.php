<?php

namespace App\Enums;

/**
 * Where a family stands with the contact details of a post matching theirs.
 */
enum ContactUnlockVerdict: string
{
    /** One click away: the details are handed over and the look is logged. */
    case Unlockable = 'unlockable';

    /** The match is there, but nobody outside the two families backed it yet. */
    case AwaitingVotes = 'awaiting_votes';

    /** The account reached its unlock caps; messages still work. */
    case CapReached = 'cap_reached';

    /** Closed posts, a block, a ban or the team holding the details. */
    case Withheld = 'withheld';
}
