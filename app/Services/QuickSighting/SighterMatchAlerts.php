<?php

namespace App\Services\QuickSighting;

use App\Enums\NotificationType;
use App\Mail\SighterNewMatch;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\NotificationPreferences;
use App\Services\Notifications\UserNotifier;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;

/**
 * "Avisame": tells whoever reported a quick sighting when a lost pet that
 * looks like the animal they saw turns up after their live search ended, so
 * leaving the follow-up page never means missing the family.
 *
 * Only close look-alikes (at or above the match threshold) count, each pair
 * once ({@see PetSightseeing::$sighter_notified_at}). The bell rings for every
 * one; the email goes out at most once a day per person and never carries
 * anyone's contact details. Pairs found by the first scan were already on the
 * follow-up page and are only stamped ({@see markShown()}).
 */
class SighterMatchAlerts
{
    /**
     * Past this, a sighting is too old for its reporter to be pinged about it.
     */
    public const int MAX_SIGHTING_AGE_DAYS = 30;

    public const int EMAIL_EVERY_HOURS = 24;

    public function __construct(
        private MatchingSettings $matching,
        private UserNotifier $notifier,
        private NotificationPreferences $preferences,
    ) {}

    /**
     * Alert the sighter about the pair if it qualifies and they were not told yet.
     */
    public function evaluate(PetSightseeing $pair): bool
    {
        if ($pair->sighter_notified_at !== null
            || $pair->match < $this->matching->matchThreshold
            || $pair->votes_balance < 0
            || $pair->isOwnerDismissed()) {
            return false;
        }

        $quickSightseeing = $this->sightingBehind($pair);

        if ($quickSightseeing === null || $pair->lostPet?->status !== PostStatus::ACTIVE->value) {
            return false;
        }

        $alreadyAnswered = SighterVerdict::query()
            ->where('pet_sightseeing_id', $pair->id)
            ->where('user_id', $quickSightseeing->user_id)
            ->exists();

        $claimed = PetSightseeing::query()
            ->whereKey($pair->getKey())
            ->whereNull('sighter_notified_at')
            ->update(['sighter_notified_at' => now()]);

        if ($claimed === 0 || $alreadyAnswered) {
            return false;
        }

        $user = $quickSightseeing->user;
        $url = route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]);
        $name = $pair->lostPet->pet_name ?: 'Una mascota perdida';

        $this->notifier->send(
            $user,
            NotificationType::SightingFollowup,
            "{$name} se parece a la mascota que viste",
            'Mirá las fotos y contanos si es: le avisamos a su familia.',
            $url,
        );

        if ($this->mayEmail($quickSightseeing)) {
            PetSightseeing::query()->whereKey($pair->getKey())->update(['sighter_emailed_at' => now()]);
            OutboundMail::send(new SighterNewMatch($pair, $url), $user->email);
        }

        activity()
            ->performedOn($pair)
            ->withProperties(['type' => 'info', 'quick_sightseeing_id' => $quickSightseeing->id])
            ->log('avisó a quien reportó el avistaje de un parecido nuevo');

        return true;
    }

    /**
     * Stamps the close look-alikes the first scan put on the follow-up page.
     */
    public function markShown(SeenPet $seenPet): void
    {
        PetSightseeing::query()
            ->where('seen_pet_id', $seenPet->id)
            ->where('match', '>=', $this->matching->matchThreshold)
            ->whereNull('sighter_notified_at')
            ->update(['sighter_notified_at' => now()]);
    }

    /**
     * The sighting a signed-in person reported, already compared once and
     * recent enough to still be worth a ping.
     */
    private function sightingBehind(PetSightseeing $pair): ?QuickSightseeing
    {
        $quickSightseeing = QuickSightseeing::query()
            ->where('linked_post_type', SeenPet::class)
            ->where('linked_post_id', $pair->seen_pet_id)
            ->whereNotNull('user_id')
            ->whereNotNull('scanned_at')
            ->with(['user', 'formSubmission'])
            ->first();

        if ($quickSightseeing === null || $quickSightseeing->user === null || $quickSightseeing->user->isBanned()) {
            return null;
        }

        $seenAt = $quickSightseeing->seen_at ?? $quickSightseeing->created_at;

        return $seenAt !== null && $seenAt->gte(now()->subDays(self::MAX_SIGHTING_AGE_DAYS))
            ? $quickSightseeing
            : null;
    }

    private function mayEmail(QuickSightseeing $quickSightseeing): bool
    {
        $user = $quickSightseeing->user;

        if (blank($user->email) || ! $this->preferences->allows($user, NotificationType::SightingFollowup)) {
            return false;
        }

        return ! PetSightseeing::query()
            ->whereIn('seen_pet_id', SeenPet::query()->select('id')->where('user_id', $user->id))
            ->where('sighter_emailed_at', '>=', now()->subHours(self::EMAIL_EVERY_HOURS))
            ->exists();
    }
}
