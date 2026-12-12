<?php

namespace App\Policies;

use App\Models\Meetup;
use App\Models\User;

/**
 * Guests get a teaser, any logged-in user gets the details, and the WhatsApp
 * group and call links are the reward for signing up.
 */
class MeetupPolicy
{
    public function manage(User $user): bool
    {
        return $user->can('manage meetups');
    }

    public function view(User $user, Meetup $meetup): bool
    {
        return ! $meetup->isDraft() || $this->manage($user);
    }

    /**
     * WhatsApp group, call link and calendar file.
     */
    public function viewPrivateLinks(User $user, Meetup $meetup): bool
    {
        return $meetup->hasAttendee($user) || $this->manage($user);
    }
}
