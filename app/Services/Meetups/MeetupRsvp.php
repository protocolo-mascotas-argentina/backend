<?php

namespace App\Services\Meetups;

use App\Mail\MeetupRsvpConfirmed;
use App\Models\Meetup;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Support\Facades\DB;

class MeetupRsvp
{
    /**
     * The meetup row is locked while counting, so two people cannot take the
     * last seat at once.
     *
     * @throws RsvpRejected
     */
    public function attend(Meetup $meetup, User $user): void
    {
        $joined = DB::transaction(function () use ($meetup, $user): bool {
            $locked = Meetup::query()->whereKey($meetup->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->hasAttendee($user)) {
                return false;
            }

            $this->guardChangesAllowed($locked);

            if ($locked->isFull()) {
                throw new RsvpRejected('El cupo de esta charla ya está completo.');
            }

            $locked->attendees()->attach($user->id);

            return true;
        });

        if ($joined) {
            OutboundMail::send(new MeetupRsvpConfirmed($meetup->fresh(), $user), $user->email);
        }
    }

    /**
     * @throws RsvpRejected
     */
    public function withdraw(Meetup $meetup, User $user): void
    {
        $this->guardChangesAllowed($meetup);

        $meetup->attendees()->detach($user->id);
    }

    private function guardChangesAllowed(Meetup $meetup): void
    {
        if ($meetup->isCancelled()) {
            throw new RsvpRejected('Esta charla fue cancelada.');
        }

        if (! $meetup->acceptsRsvpChanges()) {
            throw new RsvpRejected('Esta charla ya comenzó, no se pueden hacer cambios en la inscripción.');
        }
    }
}
