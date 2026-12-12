<?php

namespace App\Services\Intake;

use App\Models\FormSubmission;
use App\Models\PetPostMember;
use App\Models\User;
use App\Models\UserIntake;
use App\Settings\IntakeSettings;
use Carbon\CarbonInterface;

/**
 * Decides who is asked "contanos sobre vos": accounts past the grace period
 * that never posted a lost or found case and have not answered yet. Accounts
 * that only reported sightings get a longer grace period. Staff, banned and
 * anonymized accounts are never asked.
 */
class IntakeGate
{
    /**
     * Roles that run the platform: they already told us who they are.
     *
     * @var list<string>
     */
    public const array STAFF_ROLES = ['root', 'admin', 'moderator', 'support', 'volunteer'];

    /**
     * Form types that report a sighting: they earn the longer grace period,
     * not a pass. `QS` is the quick sighting form.
     *
     * @var list<string>
     */
    public const array SIGHTING_FORM_TYPES = ['SD', 'SC', 'SP', 'QS'];

    public function __construct(private IntakeSettings $settings) {}

    /**
     * Whether the wall stands in front of this account right now. The checks
     * run cheapest first: settings, then posts (most active accounts stop
     * there), then sightings, roles and the intake row.
     */
    public function mustAsk(User $user): bool
    {
        return $this->isDue($user)
            && ! $this->hasPosted($user)
            && $this->sightingGraceEndsAt($user) === null
            && $this->isPending($user);
    }

    /**
     * The wall is on, the account is past the grace period and still usable.
     */
    public function isDue(User $user): bool
    {
        if (! $this->settings->enabled || $user->isBanned() || $user->isAnonymized()) {
            return false;
        }

        return $user->created_at !== null && $user->created_at->lte(now()->subDays($this->settings->graceDays));
    }

    /**
     * Not staff, and neither answered nor snoozed.
     */
    public function isPending(User $user): bool
    {
        if ($user->hasAnyRole(self::STAFF_ROLES)) {
            return false;
        }

        $intake = $user->intake;

        return $intake === null || (! $intake->isAnswered() && ! $intake->isSnoozed());
    }

    /**
     * A lost or found post (held or co-managed), or any form that is not a
     * sighting (even deleted or still processing), means we already know what
     * they came for.
     */
    public function hasPosted(User $user): bool
    {
        return $user->lostPets()->exists()
            || $user->foundPets()->exists()
            || PetPostMember::query()->where('user_id', $user->id)->exists()
            || FormSubmission::withTrashed()
                ->where('user_id', $user->id)
                ->whereNotIn('type', self::SIGHTING_FORM_TYPES)
                ->exists();
    }

    /**
     * When an account that reported sightings but nothing else is still in its
     * longer grace period, the moment it ends; null otherwise.
     */
    public function sightingGraceEndsAt(User $user): ?CarbonInterface
    {
        $endsAt = $user->created_at?->copy()->addDays($this->settings->sightingGraceDays);

        if ($endsAt === null || $endsAt->isPast() || ! $this->hasSighted($user)) {
            return null;
        }

        return $endsAt;
    }

    public function hasSighted(User $user): bool
    {
        return $user->seenPets()->exists()
            || $user->quickSightseeings()->exists()
            || FormSubmission::withTrashed()
                ->where('user_id', $user->id)
                ->whereIn('type', self::SIGHTING_FORM_TYPES)
                ->exists();
    }

    public function canSnooze(?UserIntake $intake): bool
    {
        return ($intake->snooze_count ?? 0) < $this->settings->maxSnoozes;
    }

    /**
     * Pushes the wall away for a few days. Returns false once the snoozes are
     * used up.
     */
    public function snooze(User $user): bool
    {
        $intake = $user->intake;

        if ($intake?->isAnswered() || ! $this->canSnooze($intake)) {
            return false;
        }

        $intake ??= $user->intake()->make();
        $intake->snoozed_until = now()->addDays($this->settings->snoozeDays);
        $intake->snooze_count = $intake->snooze_count + 1;
        $intake->save();

        $user->setRelation('intake', $intake);

        return true;
    }
}
