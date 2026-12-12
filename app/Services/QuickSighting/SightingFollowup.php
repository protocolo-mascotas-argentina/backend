<?php

namespace App\Services\QuickSighting;

use App\Enums\NotificationType;
use App\Enums\QuickSightingFunnelStep;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\QuickSightingDelayedTelegram;
use App\Settings\MatchingSettings;
use App\Settings\QuickSightingSettings;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * What the sighter sees while their quick sighting is processed and compared
 * against lost pets: one phase at a time, honest about delays, and a scan
 * that is marked finished instead of guessed from an empty list.
 */
class SightingFollowup
{
    public const string PHASE_WAITING_REVIEW = 'waiting_review';

    public const string PHASE_NEEDS_ACCOUNT = 'needs_account';

    public const string PHASE_ANALYZING = 'analyzing';

    public const string PHASE_DELAYED = 'delayed';

    public const string PHASE_COMPARING = 'comparing';

    public const string PHASE_DONE = 'done';

    public const string PHASE_LINKED_CASE = 'linked_case';

    /**
     * Pairs below this similarity are never listed to the sighter.
     */
    public const int MIN_MATCH = 40;

    public const int DEFAULT_LIMIT = 20;

    /**
     * A linked sighting whose scan was never stamped (it predates the stamp,
     * or the scan job died) is treated as compared after this long.
     */
    public const int SCAN_GRACE_MINUTES = 15;

    public function __construct(
        private QuickSightingSettings $settings,
        private MatchingSettings $matching,
        private SightingFunnel $funnel,
        private SighterMatchAlerts $sighterAlerts,
    ) {}

    /**
     * A guest's sighting asks for an account only in the browser that sent
     * it ($claimable); anyone else holding the link sees it waiting for review.
     *
     * @return array{
     *     stage: string,
     *     phase: string,
     *     matches: array<int, array<string, mixed>>,
     *     total_count: int,
     *     compared_count: int,
     *     close_threshold: int,
     *     can_answer: bool,
     *     needs_phone: bool,
     *     seen_pet_id?: int,
     *     case_url?: string|null,
     * }
     */
    public function status(QuickSightseeing $quickSightseeing, bool $all = false, bool $claimable = false, ?User $viewer = null): array
    {
        $isSighter = $viewer !== null && $quickSightseeing->user_id === $viewer->id;

        $base = [
            'stage' => 'processing',
            'matches' => [],
            'total_count' => 0,
            'compared_count' => 0,
            'close_threshold' => $this->matching->matchThreshold,
            'can_answer' => $isSighter,
            'needs_phone' => $isSighter && blank($viewer->phone),
        ];

        $linkedPost = $quickSightseeing->isLinked() ? $quickSightseeing->linkedPost : null;

        if ($linkedPost === null) {
            return [...$base, 'phase' => $this->pendingPhase($quickSightseeing, $claimable)];
        }

        if (! $linkedPost instanceof SeenPet) {
            return [
                ...$base,
                'phase' => self::PHASE_LINKED_CASE,
                'case_url' => $linkedPost instanceof LostPet || $linkedPost instanceof FoundPet
                    ? route('pet.profile', $linkedPost->petable_id)
                    : null,
            ];
        }

        $pairs = PetSightseeing::query()
            ->where('seen_pet_id', $linkedPost->id)
            ->where('votes_balance', '>=', 0);

        $listed = (clone $pairs)->where('match', '>', self::MIN_MATCH);

        $listedPairs = (clone $listed)
            ->with(['lostPet.petable', 'lostPet.location'])
            ->orderByDesc('score')
            ->orderBy('distance')
            ->when(! $all, fn ($query) => $query->limit(self::DEFAULT_LIMIT))
            ->get()
            ->filter(fn (PetSightseeing $pair): bool => $pair->lostPet !== null);

        $answers = $isSighter
            ? SighterVerdict::query()
                ->where('user_id', $viewer->id)
                ->whereIn('pet_sightseeing_id', $listedPairs->modelKeys())
                ->get()
                ->keyBy('pet_sightseeing_id')
            : collect();

        $matches = $listedPairs
            ->map(fn (PetSightseeing $pair): array => $this->present($pair, $quickSightseeing, $answers->get($pair->id)))
            ->values()
            ->all();

        $phase = $this->isScanned($quickSightseeing) ? self::PHASE_DONE : self::PHASE_COMPARING;

        if ($phase === self::PHASE_DONE && $matches !== []) {
            $this->funnel->record($quickSightseeing, QuickSightingFunnelStep::ResultsShown);
        }

        return [
            ...$base,
            'stage' => 'processed',
            'phase' => $phase,
            'seen_pet_id' => $linkedPost->id,
            'matches' => $matches,
            'total_count' => (clone $listed)->count(),
            'compared_count' => (clone $pairs)->count(),
        ];
    }

    /**
     * Called once the sighting scan ran for a seen post: stamps the quick
     * sighting behind it and, when the sighter had been told about a delay,
     * rings their bell so they come back for the results.
     */
    public function markScanned(SeenPet $seenPet): void
    {
        $quickSightseeing = QuickSightseeing::query()
            ->where('linked_post_type', SeenPet::class)
            ->where('linked_post_id', $seenPet->id)
            ->whereNull('scanned_at')
            ->first();

        if ($quickSightseeing === null) {
            return;
        }

        $quickSightseeing->forceFill(['scanned_at' => now()])->save();
        $this->sighterAlerts->markShown($seenPet);
        $this->funnel->record($quickSightseeing, QuickSightingFunnelStep::ScanFinished);

        if ($quickSightseeing->delay_reported_at !== null && $quickSightseeing->user !== null) {
            $quickSightseeing->user->notify(new InAppNotification(
                NotificationType::PostLifecycle,
                'Ya comparamos tu avistaje',
                'Mirá qué mascotas perdidas se parecen a la que viste.',
                route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]),
            ));
        }
    }

    private function pendingPhase(QuickSightseeing $quickSightseeing, bool $claimable): string
    {
        if ($quickSightseeing->user_id === null) {
            return $claimable ? self::PHASE_NEEDS_ACCOUNT : self::PHASE_WAITING_REVIEW;
        }

        $minutes = $this->settings->delayMinutes;

        if ($quickSightseeing->created_at === null || $quickSightseeing->created_at->gt(now()->subMinutes($minutes))) {
            return self::PHASE_ANALYZING;
        }

        $this->reportDelay($quickSightseeing, $minutes);

        return self::PHASE_DELAYED;
    }

    private function reportDelay(QuickSightseeing $quickSightseeing, int $minutes): void
    {
        $claimed = QuickSightseeing::query()
            ->whereKey($quickSightseeing->getKey())
            ->whereNull('delay_reported_at')
            ->update(['delay_reported_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new QuickSightingDelayedTelegram($quickSightseeing, $minutes));
        } catch (Throwable $e) {
            logger()->error('Could not deliver Telegram message for a delayed quick sighting: '.$e->getMessage());
        }
    }

    private function isScanned(QuickSightseeing $quickSightseeing): bool
    {
        if ($quickSightseeing->scanned_at !== null) {
            return true;
        }

        return $quickSightseeing->linked_at === null
            || $quickSightseeing->linked_at->lt(now()->subMinutes(self::SCAN_GRACE_MINUTES));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PetSightseeing $pair, QuickSightseeing $quickSightseeing, ?SighterVerdict $verdict): array
    {
        $lostPet = $pair->lostPet;

        return [
            'id' => $pair->id,
            'score' => $pair->score,
            'match' => $pair->match,
            'close' => $pair->match >= $this->matching->matchThreshold,
            'distance' => $pair->distance,
            'pet_name' => $lostPet->pet_name,
            'mmn' => $lostPet->petable?->id,
            'thumbnail' => $lostPet->getThumbnailURL(),
            'picture' => $lostPet->getPictureURL(),
            'location' => $lostPet->location->friendly_address ?? $lostPet->location->state ?? null,
            'lost_at' => $lostPet->lost_at->translatedFormat('d M Y'),
            'reward_offered' => (bool) $lostPet->reward_optin,
            'answer' => $verdict?->answer->value,
            'shared_contact' => (bool) $verdict?->shares_contact,
            'answer_url' => route('quick-sighting.verdict', [
                'token' => $quickSightseeing->formSubmission->event_id,
                'petSightseeing' => $pair->id,
            ]),
            'url' => route('pet.sightseeings.show', [
                'petSightseeing' => $pair->id,
                'avistaje' => $quickSightseeing->formSubmission->event_id,
            ]),
        ];
    }
}
