<?php

namespace App\Services\Meetups;

use App\Mail\MeetupCancelled;
use App\Mail\MeetupUpdated;
use App\Models\Meetup;
use App\Models\User;
use App\Services\Mail\OutboundMail;

/**
 * Tells the people who signed up when a charla they plan to attend changes,
 * so nobody shows up to a cancelled or moved one.
 */
class MeetupNotifier
{
    /**
     * @param  list<string>  $changedFields  Any of {@see Meetup::LOGISTICS_FIELDS}.
     */
    public function logisticsChanged(Meetup $meetup, array $changedFields): void
    {
        if ($changedFields === [] || ! $meetup->isPublished() || $meetup->hasEnded()) {
            return;
        }

        $meetup->attendees()->get()->each(function (User $user) use ($meetup, $changedFields): void {
            OutboundMail::send(new MeetupUpdated($meetup, $user, $changedFields), $user->email);
        });
    }

    public function cancelled(Meetup $meetup): void
    {
        if ($meetup->hasEnded()) {
            return;
        }

        $meetup->attendees()->get()->each(function (User $user) use ($meetup): void {
            OutboundMail::send(new MeetupCancelled($meetup, $user), $user->email);
        });
    }
}
