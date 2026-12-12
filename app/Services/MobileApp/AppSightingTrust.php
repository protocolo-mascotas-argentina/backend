<?php

namespace App\Services\MobileApp;

use App\Enums\SightingReview;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\Bans\BanList;
use App\Settings\MobileAppSettings;

/**
 * Whether sightings from a phone linked to this account skip the review
 * window (mm-mobile docs/staff.md, account link): a verified e-mail, not on
 * the ban list, and no sighting of theirs rejected, hidden or deleted by
 * staff in the last {@see self::DEMOTION_DAYS} days.
 */
class AppSightingTrust
{
    public const int DEMOTION_DAYS = 30;

    public function __construct(private BanList $bans) {}

    public function qualifies(User $user): bool
    {
        return $this->whyNot($user) === null;
    }

    /**
     * Why it doesn't, in words for the person; null when it does.
     */
    public function whyNot(User $user): ?string
    {
        if ($user->email_verified_at === null) {
            return 'Verificá el e-mail de tu cuenta para que tus avistajes se publiquen al instante.';
        }

        if ($this->bans->blocksAny($user->email)) {
            return 'Tu cuenta no puede publicar avistajes sin revisión.';
        }

        if ($this->demoted($user)) {
            return 'El equipo rechazó un avistaje tuyo hace poco: por '.self::DEMOTION_DAYS.' días los siguientes pasan por la revisión.';
        }

        return null;
    }

    public function demoted(User $user): bool
    {
        return QuickSightseeing::query()
            ->where('user_id', $user->id)
            ->where('review_status', SightingReview::Rejected->value)
            ->where('reviewed_at', '>=', now()->subDays(self::DEMOTION_DAYS))
            ->exists();
    }

    public function windowHours(): int
    {
        return app(MobileAppSettings::class)->sightingReviewHours;
    }
}
