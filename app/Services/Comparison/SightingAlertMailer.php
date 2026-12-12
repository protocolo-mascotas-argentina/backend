<?php

namespace App\Services\Comparison;

use App\Jobs\SendSightingAlertDigestJob;
use App\Mail\SightingMatchAlert;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Services\Mail\OutboundMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Emails a lost pet's owner about urgent sighting matches without flooding
 * them: the first one goes out at once, and any that arrive within the next
 * {@see THROTTLE_MINUTES} are bundled into a single follow-up email.
 *
 * Honours the `email_essentials` gate shared by every match-related lost-post email.
 * Owners without an account are reached at their contact address.
 */
class SightingAlertMailer
{
    public const THROTTLE_MINUTES = 30;

    public function queue(PetSightseeing $pair): void
    {
        $lostPet = $pair->lostPet;

        if ($lostPet === null || $this->recipientFor($lostPet) === null) {
            return;
        }

        $nextSlot = $this->nextSlot($lostPet);

        if ($nextSlot->isFuture()) {
            SendSightingAlertDigestJob::dispatch($lostPet)->delay($nextSlot);

            return;
        }

        $this->sendPending($lostPet);
    }

    /**
     * Send every notified, not yet emailed sighting of the post in one email,
     * or reschedule when the throttle window is still open.
     */
    public function sendPending(LostPet $lostPet): int
    {
        $recipient = $this->recipientFor($lostPet);

        if ($recipient === null) {
            return 0;
        }

        return Cache::lock("sighting-alert-mail:{$lostPet->getKey()}", 30)->block(10, function () use ($lostPet, $recipient): int {
            $nextSlot = $this->nextSlot($lostPet);

            if ($nextSlot->isFuture()) {
                SendSightingAlertDigestJob::dispatch($lostPet)->delay($nextSlot);

                return 0;
            }

            $pending = PetSightseeing::query()
                ->where('lost_pet_id', $lostPet->getKey())
                ->whereNotNull('notified_at')
                ->whereNull('emailed_at')
                ->with(['seenPet.petable', 'seenPet.location'])
                ->orderByDesc('notified_at')
                ->get();

            if ($pending->isEmpty()) {
                return 0;
            }

            OutboundMail::send(new SightingMatchAlert($lostPet, $pending), $recipient);

            PetSightseeing::query()->whereKey($pending->modelKeys())->update(['emailed_at' => now()]);

            activity()
                ->performedOn($lostPet)
                ->withProperties(['type' => 'info', 'sightings' => $pending->modelKeys()])
                ->log('se envió mail de alerta de avistajes');

            return $pending->count();
        });
    }

    /**
     * Nobody, while the family has not confirmed its e-mail: the alert names
     * where the animal was seen, and an unconfirmed address may be a typo.
     * The sightings stay pending and go out with the next alert.
     */
    public function recipientFor(LostPet $lostPet): ?string
    {
        if ($lostPet->user !== null && ! $lostPet->user->hasVerifiedEmail()) {
            return null;
        }

        $email = $lostPet->user->email ?? $lostPet->contact->email;

        return filled($email) ? strtolower(trim($email)) : null;
    }

    private function nextSlot(LostPet $lostPet): Carbon
    {
        $lastEmailedAt = PetSightseeing::query()
            ->where('lost_pet_id', $lostPet->getKey())
            ->max('emailed_at');

        return $lastEmailedAt === null
            ? now()
            : Carbon::parse($lastEmailedAt)->addMinutes(self::THROTTLE_MINUTES);
    }
}
