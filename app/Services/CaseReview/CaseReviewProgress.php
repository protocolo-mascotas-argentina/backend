<?php

namespace App\Services\CaseReview;

use App\Enums\CaseReviewDecision;
use App\Enums\CaseReviewRunStatus;
use App\Enums\CaseReviewSpareStatus;
use App\Enums\CaseReviewTier;
use App\Enums\PetPostAbility;
use App\Models\CaseReviewCompletion;
use App\Models\CaseReviewItem;
use App\Models\CaseReviewMark;
use App\Models\CaseReviewRun;
use App\Models\CaseReviewSpare;
use App\Models\CaseReviewViewer;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Where one viewer stands in a case's review, and the numbers for the closing
 * summary. A post reviewed in several runs counts once, by its latest slide:
 * a post that changed has to be looked at again.
 */
class CaseReviewProgress
{
    /**
     * Seconds a single heartbeat may add, so a tab left open does not inflate
     * the time watched.
     */
    public const MAX_HEARTBEAT_SECONDS = 60;

    /**
     * Ids of the latest slide of every post reviewed for the case.
     *
     * @return Builder<CaseReviewItem>
     */
    public function latestItems(LostPet $lostPet): Builder
    {
        $runs = $lostPet->caseReviewRuns()->where('status', CaseReviewRunStatus::Ready)->select('id');

        return CaseReviewItem::query()->whereIn('id', CaseReviewItem::query()
            ->whereIn('case_review_run_id', $runs)
            ->selectRaw('MAX(id)')
            ->groupBy('kind', 'counterpart_id'));
    }

    /**
     * @return array{
     *     total: int, reviewed: int, remaining: int, coverage: int, pending_decisions: int,
     *     found: int, seen: int, by_reason: array<string, int>, rescued: int,
     *     urgent: int, kept: int, without_photo: int, spared: int, promoted: int,
     *     seconds_watched: int, new_since: int
     * }
     */
    public function summary(LostPet $lostPet, User $viewer): array
    {
        $items = $this->latestItems($lostPet)
            ->get(['id', 'kind', 'tier', 'reasons', 'needs_decision', 'urgent', 'has_photo']);

        $marks = $this->marksFor($viewer, $items->pluck('id'));
        $byReason = [];

        foreach ($items as $item) {
            foreach ($item->reasonCodes() as $reason) {
                $byReason[$reason->value] = ($byReason[$reason->value] ?? 0) + 1;
            }
        }

        $reviewed = $items->filter(fn (CaseReviewItem $item): bool => $this->isReviewed($item, $marks->get($item->id)))->count();
        $total = $items->count();

        return [
            'total' => $total,
            'reviewed' => $reviewed,
            'remaining' => $total - $reviewed,
            'coverage' => $total === 0 ? 0 : (int) floor($reviewed * 100 / $total),
            'pending_decisions' => $items->filter(fn (CaseReviewItem $item): bool => $item->needs_decision && ! $this->isDecided($marks->get($item->id)))->count(),
            'found' => $items->where('kind.value', 'found')->count(),
            'seen' => $items->where('kind.value', 'seen')->count(),
            'by_reason' => $byReason,
            'rescued' => $items->where('tier', CaseReviewTier::Rescued)->count(),
            'urgent' => $items->where('urgent', true)->count(),
            'kept' => $items->where('tier', CaseReviewTier::Kept)->count(),
            'without_photo' => $items->where('has_photo', false)->count(),
            'spared' => CaseReviewSpare::query()->where('lost_pet_id', $lostPet->id)->where('user_id', $viewer->id)->count(),
            'promoted' => CaseReviewSpare::query()->where('lost_pet_id', $lostPet->id)->where('status', CaseReviewSpareStatus::Promoted)->count(),
            'seconds_watched' => (int) CaseReviewViewer::query()->where('lost_pet_id', $lostPet->id)->where('user_id', $viewer->id)->value('seconds_watched'),
            'new_since' => $this->newSinceLastRun($lostPet),
        ];
    }

    /**
     * Found and seen posts published since the latest run was built: what the
     * next run will bring. Cached briefly; it shows on every visit.
     */
    public function newSinceLastRun(LostPet $lostPet): int
    {
        $builtAt = $lostPet->caseReviewRuns()->where('status', CaseReviewRunStatus::Ready)->max('built_at');

        if ($builtAt === null) {
            return 0;
        }

        return Cache::remember("case-review:new-since:{$lostPet->id}:".strtotime((string) $builtAt), now()->addMinutes(10), fn (): int => FoundPet::query()->where('created_at', '>', $builtAt)->count()
            + SeenPet::query()->where('created_at', '>', $builtAt)->count());
    }

    /**
     * @param  Collection<int, int>  $itemIds
     * @return Collection<int, CaseReviewDecision> decision by item id
     */
    public function marksFor(User $viewer, Collection $itemIds): Collection
    {
        if ($itemIds->isEmpty()) {
            return collect();
        }

        $decisions = collect();

        foreach ($itemIds->chunk(1000) as $chunk) {
            CaseReviewMark::query()
                ->where('user_id', $viewer->id)
                ->whereIn('case_review_item_id', $chunk->values()->all())
                ->get(['case_review_item_id', 'decision'])
                ->each(fn (CaseReviewMark $mark) => $decisions->put($mark->case_review_item_id, $mark->decision));
        }

        return $decisions;
    }

    /**
     * Records slides as seen or decided. "Seen" never overwrites a decision,
     * and only slides of this case are touched.
     *
     * @param  array<int, array{id: int, decision: string}>  $marks
     */
    public function record(LostPet $lostPet, User $viewer, array $marks): int
    {
        $decisions = collect($marks)
            ->mapWithKeys(fn (array $mark): array => [(int) $mark['id'] => CaseReviewDecision::from($mark['decision'])])
            ->reject(fn (CaseReviewDecision $decision): bool => $decision === CaseReviewDecision::Spared);

        if ($decisions->isEmpty()) {
            return 0;
        }

        $ids = CaseReviewItem::query()
            ->whereIn('id', $decisions->keys()->all())
            ->whereIn('case_review_run_id', $lostPet->caseReviewRuns()->select('id'))
            ->pluck('id');

        $existing = $this->marksFor($viewer, $ids);
        $now = now();

        $rows = $ids
            ->reject(fn (int $id): bool => $decisions[$id] === CaseReviewDecision::Seen && $existing->has($id))
            ->reject(fn (int $id): bool => $existing->get($id) === CaseReviewDecision::Spared)
            ->map(fn (int $id): array => [
                'case_review_item_id' => $id,
                'user_id' => $viewer->id,
                'decision' => $decisions[$id]->value,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        CaseReviewMark::query()->upsert($rows, ['case_review_item_id', 'user_id'], ['decision', 'updated_at']);

        return count($rows);
    }

    public function addWatchTime(LostPet $lostPet, User $viewer, int $seconds): void
    {
        $seconds = max(0, min(self::MAX_HEARTBEAT_SECONDS, $seconds));

        $row = CaseReviewViewer::query()->firstOrCreate(['lost_pet_id' => $lostPet->id, 'user_id' => $viewer->id]);
        $row->increment('seconds_watched', $seconds, ['last_watched_at' => now()]);
    }

    /**
     * The family's progress, for moderators looking at the same case.
     *
     * @return array{reviewed: int, total: int, coverage: int}|null
     */
    public function ownerProgress(LostPet $lostPet): ?array
    {
        $owner = $lostPet->user;

        if (! $owner instanceof User) {
            return null;
        }

        $summary = $this->summary($lostPet, $owner);

        return ['reviewed' => $summary['reviewed'], 'total' => $summary['total'], 'coverage' => $summary['coverage']];
    }

    /**
     * Records that the viewer went through every case, once per update. Called
     * after progress is saved; cheap enough to run on each batch.
     */
    public function checkCompletion(LostPet $lostPet, User $viewer): ?CaseReviewCompletion
    {
        $summary = $this->summary($lostPet, $viewer);

        if ($summary['total'] === 0 || $summary['reviewed'] < $summary['total']) {
            return null;
        }

        $runId = CaseReviewRun::query()->where('lost_pet_id', $lostPet->id)->where('status', CaseReviewRunStatus::Ready)->max('id');

        return CaseReviewCompletion::query()->firstOrCreate([
            'case_review_run_id' => $runId,
            'user_id' => $viewer->id,
        ], [
            'lost_pet_id' => $lostPet->id,
            'is_owner' => $viewer->can(PetPostAbility::Manage, $lostPet),
            'is_staff' => $viewer->can(CaseReviewAccess::STAFF_PERMISSION),
            'cases_count' => $summary['total'],
            'seconds_watched' => $summary['seconds_watched'],
            'completed_at' => now(),
        ]);
    }

    /**
     * Everyone who has reviewed the case, the family first, with how far each
     * got. Built from a fixed number of queries whatever the number of people.
     *
     * @return Collection<int, array{user: User, owner: bool, staff: bool, reviewed: int, total: int, coverage: int, pending: int, spared: int, seconds: int, minutes: int, completed_at: Carbon|null, current: bool, last_watched_at: Carbon|null}>
     */
    public function people(LostPet $lostPet): Collection
    {
        $items = $this->latestItems($lostPet)->get(['id', 'needs_decision'])->keyBy('id');
        $total = $items->count();

        $marks = collect();

        foreach ($items->keys()->chunk(1000) as $chunk) {
            CaseReviewMark::query()->whereIn('case_review_item_id', $chunk->all())->get(['case_review_item_id', 'user_id', 'decision'])
                ->each(fn (CaseReviewMark $mark) => $marks->push($mark));
        }

        $marksByUser = $marks->groupBy('user_id');
        $viewers = CaseReviewViewer::query()->where('lost_pet_id', $lostPet->id)->get()->keyBy('user_id');
        $spares = CaseReviewSpare::query()->where('lost_pet_id', $lostPet->id)->toBase()
            ->selectRaw('user_id, COUNT(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $completions = CaseReviewCompletion::query()->where('lost_pet_id', $lostPet->id)->latest('completed_at')->get()->unique('user_id')->keyBy('user_id');
        $latestRunId = $lostPet->caseReviewRuns()->where('status', CaseReviewRunStatus::Ready)->max('id');

        $userIds = $marksByUser->keys()->merge($viewers->keys())->merge($completions->keys())->unique()->values();
        $users = User::query()->whereIn('id', $userIds->all())->with('profile.media')->get()->keyBy('id');

        return $userIds
            ->map(function (int $userId) use ($users, $items, $marksByUser, $viewers, $spares, $completions, $latestRunId, $total, $lostPet): ?array {
                $user = $users->get($userId);

                if (! $user instanceof User) {
                    return null;
                }

                $decisions = $marksByUser->get($userId, collect())->keyBy('case_review_item_id');
                $reviewed = $items->filter(fn (CaseReviewItem $item): bool => $this->isReviewed($item, $decisions->get($item->id)?->decision))->count();
                $pending = $items->filter(fn (CaseReviewItem $item): bool => $item->needs_decision && ! $this->isDecided($decisions->get($item->id)?->decision))->count();
                $completion = $completions->get($userId);

                return [
                    'user' => $user,
                    'owner' => $user->can(PetPostAbility::Manage, $lostPet),
                    'staff' => $user->can(CaseReviewAccess::STAFF_PERMISSION),
                    'reviewed' => $reviewed,
                    'total' => $total,
                    'coverage' => $total === 0 ? 0 : (int) floor($reviewed * 100 / $total),
                    'pending' => $pending,
                    'spared' => (int) $spares->get($userId, 0),
                    'seconds' => (int) $viewers->get($userId)?->seconds_watched,
                    'minutes' => (int) ceil(((int) $viewers->get($userId)?->seconds_watched) / 60),
                    'completed_at' => $completion?->completed_at,
                    'current' => $completion !== null && $completion->case_review_run_id === $latestRunId,
                    'last_watched_at' => $viewers->get($userId)?->last_watched_at,
                ];
            })
            ->filter()
            ->sortByDesc(fn (array $person): array => [$person['owner'], $person['coverage']])
            ->values();
    }

    public function latestRun(LostPet $lostPet): ?CaseReviewRun
    {
        return CaseReviewRun::query()->where('lost_pet_id', $lostPet->id)->orderByDesc('number')->first();
    }

    private function isReviewed(CaseReviewItem $item, ?CaseReviewDecision $decision): bool
    {
        if ($decision === null) {
            return false;
        }

        return ! $item->needs_decision || $this->isDecided($decision);
    }

    private function isDecided(?CaseReviewDecision $decision): bool
    {
        return in_array($decision, [CaseReviewDecision::Discarded, CaseReviewDecision::Spared], true);
    }
}
