<?php

namespace App\Services\MobileApp;

use App\Enums\AppReportReason;
use App\Enums\SightingReview;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Settings\MobileAppSettings;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Support\Facades\DB;

/**
 * The review window for sightings sent from the phone app (docs/staff.md in
 * mm-mobile). They arrive pending and visible to staff only; a moderator
 * approves them (logged-in users see them, as every quick sighting) or
 * rejects them (they stay with staff). Pending ones nobody looked at are
 * approved after MobileAppSettings::sightingReviewHours, 0 meaning never.
 *
 * The admin panel, the scheduled sweep and, later, the app's staff screens
 * all go through here, so each way of settling one does the same thing.
 */
class AppSightingReview
{
    public function __construct(private MobileAppSettings $settings) {}

    /**
     * Approves a pending sighting. False when it was already settled.
     */
    public function approve(QuickSightseeing $sighting, ?User $moderator, ?SightseeingVisibility $visibility = null): bool
    {
        $visibility ??= SightseeingVisibility::Auth;

        $done = $this->settle($sighting, [
            'review_status' => SightingReview::Approved->value,
            'visibility' => $visibility->value,
            'review_reason' => null,
        ], $moderator);

        if ($done) {
            activity()
                ->causedBy($moderator)
                ->performedOn($sighting)
                ->withProperties(['type' => 'info', 'visibility' => $visibility->value, 'auto' => $moderator === null])
                ->log($moderator === null ? 'aprobó solo el avistaje de la app (pasó el plazo de revisión)' : 'aprobó el avistaje de la app');
        }

        return $done;
    }

    /**
     * Rejects a pending sighting, or one from a linked account that went out
     * without waiting: it stays visible to staff only, and its account waits
     * in the window again for a while (AppSightingTrust). With `$afterwards`
     * (staff hid or deleted it), an approved one counts too. False when there
     * was nothing to reject.
     */
    public function reject(QuickSightseeing $sighting, User $moderator, AppReportReason $reason, bool $afterwards = false): bool
    {
        $from = [SightingReview::Pending, SightingReview::Trusted, ...($afterwards ? [SightingReview::Approved] : [])];

        $done = $this->settle($sighting, [
            'review_status' => SightingReview::Rejected->value,
            'visibility' => SightseeingVisibility::Admin->value,
            'review_reason' => $reason->value,
        ], $moderator, $from);

        if ($done) {
            activity()
                ->causedBy($moderator)
                ->performedOn($sighting)
                ->withProperties(['type' => 'info', 'reason' => $reason->value])
                ->log('rechazó el avistaje de la app: '.$reason->label());
        }

        return $done;
    }

    /**
     * Approves the pending sightings older than the review window. Returns how many.
     */
    public function approveStale(): int
    {
        $hours = $this->settings->sightingReviewHours;

        if ($hours <= 0) {
            return 0;
        }

        $approved = 0;

        QuickSightseeing::query()
            ->where('review_status', SightingReview::Pending->value)
            ->where('created_at', '<=', now()->subHours($hours))
            ->chunkById(100, function ($sightings) use (&$approved) {
                foreach ($sightings as $sighting) {
                    $approved += (int) $this->approve($sighting, null);
                }
            });

        return $approved;
    }

    /**
     * Only a row still in one of `$from` changes: two moderators, or a
     * moderator and the sweep, cannot both settle the same sighting.
     *
     * @param  array<string, mixed>  $values
     * @param  list<SightingReview>  $from
     */
    private function settle(QuickSightseeing $sighting, array $values, ?User $moderator, array $from = [SightingReview::Pending]): bool
    {
        $values += ['reviewed_at' => now(), 'reviewed_by' => $moderator?->id];

        $changed = DB::table($sighting->getTable())
            ->where('id', $sighting->id)
            ->whereIn('review_status', array_map(fn (SightingReview $r) => $r->value, $from))
            ->update($values + ['updated_at' => now()]);

        if ($changed === 0) {
            $sighting->refresh();

            return false;
        }

        $sighting->refresh();

        return true;
    }
}
