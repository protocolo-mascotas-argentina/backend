<?php

namespace App\Services\QuickSighting;

use App\Enums\QuickSightingFunnelStep;
use App\Jobs\ProcessQuickSightseeingJob;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * A guest's quick sighting waits unprocessed until they sign in. The browser
 * that sent it keeps its event id in an encrypted cookie; logging in or
 * signing up in that browser hands the sighting to the account and starts the
 * search. The follow-up link alone never claims anything: it gets shared.
 */
class GuestSightingClaim
{
    public const string COOKIE = 'mm_quick_sighting';

    public const int CLAIM_HOURS = 24;

    public function __construct(private SightingFunnel $funnel) {}

    public function remember(QuickSightseeing $quickSightseeing): void
    {
        Cookie::queue(self::COOKIE, $quickSightseeing->formSubmission->event_id, self::CLAIM_HOURS * 60);
    }

    /**
     * Whether this browser sent this sighting and may still take it to an account.
     */
    public function isClaimableFrom(Request $request, QuickSightseeing $quickSightseeing): bool
    {
        return $quickSightseeing->user_id === null
            && $quickSightseeing->created_at !== null
            && $quickSightseeing->created_at->gt(now()->subHours(self::CLAIM_HOURS))
            && $request->cookie(self::COOKIE) === $quickSightseeing->formSubmission->event_id;
    }

    /**
     * Hand this browser's guest sighting to the account and start processing it.
     */
    public function claim(Request $request, User $user): ?QuickSightseeing
    {
        $eventId = $request->cookie(self::COOKIE);

        if (! is_string($eventId) || $eventId === '' || $user->isBanned()) {
            return null;
        }

        $quickSightseeing = QuickSightseeing::query()
            ->whereNull('user_id')
            ->where('created_at', '>', now()->subHours(self::CLAIM_HOURS))
            ->whereHas('formSubmission', fn ($query) => $query->where('event_id', $eventId)->where('type', 'QS'))
            ->first();

        Cookie::queue(Cookie::forget(self::COOKIE));

        if ($quickSightseeing === null) {
            return null;
        }

        $claimed = QuickSightseeing::query()
            ->whereKey($quickSightseeing->getKey())
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($claimed === 0) {
            return null;
        }

        $quickSightseeing->refresh();
        $quickSightseeing->formSubmission()->whereNull('user_id')->update(['user_id' => $user->id]);

        activity()
            ->causedBy($user)
            ->performedOn($quickSightseeing->formSubmission)
            ->log('se quedó con el avistamiento rápido que cargó sin cuenta');

        $this->funnel->record($quickSightseeing, QuickSightingFunnelStep::Claimed);

        if (! $quickSightseeing->isLinked() || $quickSightseeing->linked_post_type === SeenPet::class) {
            ProcessQuickSightseeingJob::dispatch($quickSightseeing);
        }

        return $quickSightseeing;
    }

    /**
     * The sighting an account claimed recently, to bring them back to its
     * follow-up when they verify their email on another device.
     */
    public function recentlyClaimed(User $user): ?QuickSightseeing
    {
        return QuickSightseeing::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>', now()->subHours(self::CLAIM_HOURS))
            ->latest('id')
            ->first();
    }
}
