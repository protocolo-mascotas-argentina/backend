<?php

namespace App\Services\CaseReview;

use App\Actions\EmbedPetPhotos;
use App\Actions\ScorePhotoSimilarity;
use App\Enums\CaseReviewReason;
use App\Enums\CaseReviewRunStatus;
use App\Enums\CaseReviewTier;
use App\Enums\PetPostKind;
use App\Models\CaseReviewItem;
use App\Models\CaseReviewRun;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Services\Comparison\ComparisonTraits;
use App\Services\MatchingShowcase\CandidateFunnel;
use App\Services\MatchingShowcase\ShowcaseCandidate;
use App\Services\Process\Geo\BoundingBox;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Builds one run of "Repaso caso por caso": every found and seen post the
 * engine scanned for a lost case, from a week before the loss up to today,
 * with *every* reason it was ruled out (the showcase stops at the first).
 *
 * Strict discards (species, sex, dates, distance, already closed) play in a
 * fast-forward montage unless the photos look alike enough to deserve human
 * eyes, because the data behind a discard is loaded by people and is often
 * wrong. Fresh sightings never fast-forward. See {@see CaseReviewTier}.
 *
 * After the first run, only posts that are new, or changed since they were
 * last reviewed, are stored again, so a family continues where they left off.
 * Everything here reads stored data; only `$spend` lets it embed the lost
 * pet's photos and score the photos of the pairs the engine kept.
 */
class CaseReviewBuilder
{
    private const INSERT_CHUNK = 500;

    public function __construct(
        private readonly CandidateFunnel $funnel,
        private readonly ComparisonTraits $traits,
        private readonly ScorePhotoSimilarity $scorePhotoSimilarity,
        private readonly EmbedPetPhotos $embedder,
        private readonly MatchingSettings $settings,
    ) {}

    /**
     * Fills a run created in the Building state and marks it ready.
     */
    public function build(CaseReviewRun $run, bool $spend = false): CaseReviewRun
    {
        $lostPet = $run->lostPet;
        $lostPet->loadMissing(['location', 'petable.tags']);

        if ($lostPet->petable === null || data_get($lostPet, 'location.lat') === null || data_get($lostPet, 'location.lng') === null) {
            throw new CaseReviewNotBuildable('La publicación necesita una mascota y una ubicación geolocalizada para repasar los casos.');
        }

        [$from, $to] = $this->funnel->window($lostPet, untilToday: true);
        $radius = $this->funnel->radius($lostPet, $to);
        $universe = $this->funnel->universe($from, $to, ['status', 'updated_at'], withUnplaced: true);
        $petUpdatedAt = $this->petUpdatedAt($universe);

        $candidates = $this->pending($lostPet, $run, $universe, $petUpdatedAt);

        if ($spend) {
            $this->embedLostPet($lostPet);
        }

        $box = $this->funnel->box($lostPet, $radius);
        $hasLooks = $this->funnel->scoreLooks($lostPet, $candidates);
        $reasons = $candidates->mapWithKeys(fn (ShowcaseCandidate $candidate): array => [$candidate->ref() => $this->strictReasons($lostPet, $candidate, $box, $radius)]);

        $clean = $candidates->filter(fn (ShowcaseCandidate $candidate): bool => $reasons[$candidate->ref()] === []);
        $this->scoreTraits($lostPet, $clean, $radius);

        $photos = $this->funnel->storedPhotoScores($lostPet, $candidates);
        $scored = $spend ? $this->spendOnPhotos($lostPet, $clean, $photos) : 0;
        $photos = $scored > 0 ? $this->funnel->storedPhotoScores($lostPet, $candidates) : $photos;

        $dismissed = $this->ownerDismissed($lostPet);
        $rows = $candidates->map(fn (ShowcaseCandidate $candidate): array => $this->row(
            $lostPet,
            $candidate,
            $reasons[$candidate->ref()],
            $photos->get($candidate->ref()),
            isset($dismissed[$candidate->ref()]),
            $petUpdatedAt,
        ));

        $stats = $this->stats($lostPet, $universe, $box, $radius, $hasLooks);

        DB::transaction(function () use ($run, $rows, $universe, $from, $to, $radius, $scored, $stats): void {
            $run->items()->delete();

            $this->ordered($rows)
                ->map(fn (array $row, int $position): array => $this->forInsert($run, [...$row, 'position' => $position]))
                ->chunk(self::INSERT_CHUNK)
                ->each(fn (Collection $chunk) => CaseReviewItem::query()->insert($chunk->values()->all()));

            $run->fill([
                'status' => CaseReviewRunStatus::Ready,
                'window_from' => $from,
                'window_to' => $to,
                'radius_km' => $radius,
                'scanned_count' => $universe->count(),
                'items_count' => $rows->count(),
                'photo_pairs_scored' => $scored,
                'stats' => $stats,
                'error' => null,
                'built_at' => now(),
            ])->save();
        });

        return $run->refresh();
    }

    /**
     * Posts never reviewed before, or whose post or pet changed after they
     * last were (a fixed sex, a new photo), keyed by ref.
     *
     * @param  Collection<int, ShowcaseCandidate>  $universe
     * @param  Collection<int, Carbon>  $petUpdatedAt
     * @return Collection<string, ShowcaseCandidate>
     */
    private function pending(LostPet $lostPet, CaseReviewRun $run, Collection $universe, Collection $petUpdatedAt): Collection
    {
        $reviewed = CaseReviewItem::query()
            ->whereIn('case_review_run_id', $lostPet->caseReviewRuns()->whereKeyNot($run->id)->where('status', CaseReviewRunStatus::Ready)->select('id'))
            ->selectRaw('kind, counterpart_id, MAX(counterpart_updated_at) as reviewed_at')
            ->groupBy('kind', 'counterpart_id')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => ["{$row->kind}:{$row->counterpart_id}" => $row->reviewed_at === null ? null : Carbon::parse($row->reviewed_at)]);

        return $universe
            ->filter(function (ShowcaseCandidate $candidate) use ($reviewed, $petUpdatedAt): bool {
                if (! $reviewed->has($candidate->ref())) {
                    return true;
                }

                $reviewedAt = $reviewed->get($candidate->ref());
                $changedAt = $this->changedAt($candidate, $petUpdatedAt);

                return $reviewedAt !== null && $changedAt !== null && $changedAt->gt($reviewedAt);
            })
            ->keyBy(fn (ShowcaseCandidate $candidate): string => $candidate->ref());
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $universe
     * @return Collection<int, Carbon>
     */
    private function petUpdatedAt(Collection $universe): Collection
    {
        $ids = $universe
            ->filter(fn (ShowcaseCandidate $candidate): bool => $candidate->post->petable_type === Pet::class)
            ->map(fn (ShowcaseCandidate $candidate): int => (int) $candidate->post->petable_id)
            ->unique()
            ->values();

        $updatedAt = collect();

        foreach ($ids->chunk(1000) as $chunk) {
            Pet::query()
                ->whereIn('id', $chunk->all())
                ->toBase()
                ->pluck('updated_at', 'id')
                ->filter()
                ->each(fn (string $moment, int $id) => $updatedAt->put($id, Carbon::parse($moment)));
        }

        return $updatedAt;
    }

    /**
     * @param  Collection<int, Carbon>  $petUpdatedAt
     */
    private function changedAt(ShowcaseCandidate $candidate, Collection $petUpdatedAt): ?CarbonInterface
    {
        $post = $candidate->post->updated_at;
        $pet = $petUpdatedAt->get((int) $candidate->post->petable_id);

        return match (true) {
            $post === null => $pet,
            $pet === null => $post,
            default => $post->max($pet),
        };
    }

    private function embedLostPet(LostPet $lostPet): void
    {
        try {
            $this->embedder->execute($lostPet->petable);
        } catch (Throwable $e) {
            logger()->warning("Case review lost pet embedding failed: LOST_PET_ID='{$lostPet->id}' ERROR='{$e->getMessage()}'");
        }
    }

    /**
     * Every strict filter the post fails, each with the values behind it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function strictReasons(LostPet $lostPet, ShowcaseCandidate $candidate, BoundingBox $box, int $radius): array
    {
        $reasons = [];
        $placed = $this->funnel->isPlaced($candidate);
        $outside = $placed && $this->funnel->rejectsRadius($lostPet, $candidate, $box);

        if ($this->funnel->rejectsSpecies($lostPet, $candidate)) {
            $reasons[] = ['code' => CaseReviewReason::Species->value, 'lost' => $lostPet->species, 'theirs' => $candidate->post->species];
        }

        if ($this->funnel->rejectsSex($lostPet, $candidate)) {
            $reasons[] = ['code' => CaseReviewReason::Sex->value, 'lost' => $lostPet->gender, 'theirs' => $candidate->post->gender];
        }

        if ($this->funnel->rejectsDates($lostPet, $candidate)) {
            $occurred = $candidate->occurredAt();
            $reasons[] = [
                'code' => CaseReviewReason::Dates->value,
                'days_before' => $occurred === null ? null : (int) $occurred->copy()->startOfDay()->diffInDays($lostPet->lost_at->copy()->startOfDay()),
            ];
        }

        if (! $placed) {
            $reasons[] = ['code' => CaseReviewReason::Unplaced->value];
        }

        if ($outside) {
            $reasons[] = ['code' => CaseReviewReason::Radius->value, 'km' => (int) round((float) $candidate->distanceKm), 'radius_km' => $radius];
        }

        if ($candidate->post->status !== PostStatus::ACTIVE->value) {
            $reasons[] = ['code' => CaseReviewReason::Closed->value, 'status' => $candidate->post->status];
        }

        return $reasons;
    }

    /**
     * The engine's stored score, or the same PetCompare code for a pair it
     * never stored. Only posts that passed every strict filter get here.
     *
     * @param  Collection<string, ShowcaseCandidate>  $clean
     */
    private function scoreTraits(LostPet $lostPet, Collection $clean, int $radius): void
    {
        $stored = $this->funnel->storedMatches($lostPet, $clean);

        $clean->each(function (ShowcaseCandidate $candidate) use ($lostPet, $stored, $radius): void {
            $row = $stored->get($candidate->ref());

            if ($row !== null) {
                $candidate->traitScore = $row['score'];
                $candidate->traitMatch = $row['match'];
                $candidate->comparisonId = $row['id'];

                return;
            }

            [$candidate->traitScore, $candidate->traitMatch] = $this->funnel->computeMatch($lostPet, $candidate, $radius);
            $candidate->traitComputed = true;
        });
    }

    /**
     * Scores (pay-once) the photos of pairs that passed the strict filters
     * and have no stored photo score, up to the showcase's per-build cap.
     *
     * @param  Collection<string, ShowcaseCandidate>  $clean
     * @param  Collection<string, mixed>  $photos
     */
    private function spendOnPhotos(LostPet $lostPet, Collection $clean, Collection $photos): int
    {
        $budget = (int) config('biz.matching_showcase.max_photo_pairs');
        $scored = 0;

        foreach ($clean as $ref => $candidate) {
            if ($scored >= $budget) {
                break;
            }

            if ($photos->has($ref)) {
                continue;
            }

            $scored++;

            try {
                $candidate->post->loadMissing('petable');
                $this->scorePhotoSimilarity->execute($lostPet, $candidate->post);
            } catch (Throwable $e) {
                logger()->warning("Case review photo score failed: LOST_PET_ID='{$lostPet->id}' REF='{$ref}' ERROR='{$e->getMessage()}'");
            }
        }

        return $scored;
    }

    /**
     * Pairs the family already dismissed from their matches: reviewed.
     *
     * @return array<string, bool>
     */
    private function ownerDismissed(LostPet $lostPet): array
    {
        return PetComparison::query()->where('lost_pet_id', $lostPet->id)->whereNotNull('owner_dismissed_at')->pluck('found_pet_id')
            ->map(fn (int $id): string => "found:{$id}")
            ->merge(PetSightseeing::query()->where('lost_pet_id', $lostPet->id)->whereNotNull('owner_dismissed_at')->pluck('seen_pet_id')
                ->map(fn (int $id): string => "seen:{$id}"))
            ->mapWithKeys(fn (string $ref): array => [$ref => true])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $reasons
     * @param  Collection<int, Carbon>  $petUpdatedAt
     * @return array<string, mixed>
     */
    private function row(LostPet $lostPet, ShowcaseCandidate $candidate, array $reasons, mixed $photo, bool $dismissed, Collection $petUpdatedAt): array
    {
        $similarity = $photo?->score !== null ? (float) $photo->score : $candidate->lookScore;
        $urgent = $candidate->kind === PetPostKind::Seen && $this->isUrgent($candidate);

        if ($reasons === [] && $candidate->traitScore !== null && $candidate->traitScore < $this->settings->comparisonThreshold) {
            $reasons[] = ['code' => CaseReviewReason::Traits->value, 'match' => $candidate->traitMatch];
        }

        $tier = $this->tier($candidate, $reasons, $similarity, $urgent);

        return [
            'ref' => $candidate->ref(),
            'kind' => $candidate->kind->value,
            'counterpart_id' => $candidate->post->getKey(),
            'tier' => $tier,
            'reasons' => $reasons,
            'needs_decision' => $tier->needsDecision() && ! $dismissed,
            'urgent' => $urgent,
            'has_photo' => $similarity !== null,
            'photo_score' => $similarity === null ? null : round($similarity, 4),
            'trait_match' => $candidate->traitMatch,
            'comparison_id' => $candidate->comparisonId,
            'best_lost_media_id' => $photo?->best_lost_media_id,
            'best_counterpart_media_id' => $photo?->best_counterpart_media_id,
            'distance_km' => $candidate->distanceKm === null ? null : (int) round($candidate->distanceKm),
            'occurred_at' => $candidate->occurredAt(),
            'counterpart_updated_at' => $this->changedAt($candidate, $petUpdatedAt),
            'details' => $tier->isFullSlide() ? $this->details($lostPet, $candidate, $dismissed) : null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $reasons
     */
    private function tier(ShowcaseCandidate $candidate, array $reasons, ?float $similarity, bool $urgent): CaseReviewTier
    {
        $codes = array_column($reasons, 'code');
        $strict = array_values(array_filter($codes, fn (string $code): bool => CaseReviewReason::from($code)->isStrict()));

        if ($strict === []) {
            return $codes === [] ? CaseReviewTier::Kept : CaseReviewTier::Traits;
        }

        $sameSpecies = ! in_array(CaseReviewReason::Species->value, $strict, true);

        if ($similarity !== null && $similarity >= $this->rescueScore($candidate, $strict)) {
            return CaseReviewTier::Rescued;
        }

        return $urgent && $sameSpecies ? CaseReviewTier::Urgent : CaseReviewTier::Montage;
    }

    /**
     * How alike the photos must look for a strict discard to get a full slide.
     *
     * @param  array<int, string>  $strict
     */
    private function rescueScore(ShowcaseCandidate $candidate, array $strict): float
    {
        if (in_array(CaseReviewReason::Species->value, $strict, true)) {
            return $this->settings->rescueSpeciesScore;
        }

        if ($candidate->kind === PetPostKind::Seen && $strict === [CaseReviewReason::Sex->value]) {
            return min($this->settings->rescueStrictScore, (float) config('biz.matching_showcase.min_photo_score'));
        }

        return $this->settings->rescueStrictScore;
    }

    private function isUrgent(ShowcaseCandidate $candidate): bool
    {
        $seenAt = $candidate->occurredAt();

        return $seenAt !== null && $seenAt->greaterThanOrEqualTo(now()->subHours($this->settings->urgentSightingHours));
    }

    /**
     * The trait-by-trait reading frozen for a full slide.
     *
     * @return array<string, mixed>
     */
    private function details(LostPet $lostPet, ShowcaseCandidate $candidate, bool $dismissed): array
    {
        $candidate->post->loadMissing('petable');
        $theirs = $candidate->post->petable instanceof Pet ? $candidate->post->petable : null;
        $mine = $lostPet->petable instanceof Pet ? $lostPet->petable : null;

        return [
            'traits' => $this->traits->rowsFor($mine, $theirs),
            'colors' => $this->traits->coatColorsFor($mine, $theirs),
            'owner_dismissed' => $dismissed,
            'trait_computed' => $candidate->traitComputed,
        ];
    }

    /**
     * Sightings first; then found posts. Inside each kind the full slides
     * lead and the montage closes, grouped by its first reason. Full sighting
     * slides play freshest first whatever their tier (time is what matters);
     * full found slides by tier (kept, rescued, traits), most alike first.
     *
     * @param  Collection<string, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function ordered(Collection $rows): Collection
    {
        return $rows->sort(function (array $a, array $b): int {
            $byKind = ($a['kind'] === PetPostKind::Seen->value ? 0 : 1) <=> ($b['kind'] === PetPostKind::Seen->value ? 0 : 1);

            if ($byKind !== 0) {
                return $byKind;
            }

            $byMontage = ($a['tier'] === CaseReviewTier::Montage) <=> ($b['tier'] === CaseReviewTier::Montage);

            if ($byMontage !== 0) {
                return $byMontage;
            }

            if ($a['tier'] === CaseReviewTier::Montage) {
                return [$a['reasons'][0]['code'] ?? '', $b['occurred_at']?->getTimestamp() ?? 0]
                    <=> [$b['reasons'][0]['code'] ?? '', $a['occurred_at']?->getTimestamp() ?? 0];
            }

            if ($a['kind'] === PetPostKind::Seen->value) {
                return ($b['occurred_at']?->getTimestamp() ?? 0) <=> ($a['occurred_at']?->getTimestamp() ?? 0);
            }

            return [$a['tier']->priority(), $b['photo_score'] ?? -1] <=> [$b['tier']->priority(), $a['photo_score'] ?? -1];
        })->values();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function forInsert(CaseReviewRun $run, array $row): array
    {
        return [
            'case_review_run_id' => $run->id,
            'kind' => $row['kind'],
            'counterpart_id' => $row['counterpart_id'],
            'position' => $row['position'],
            'tier' => $row['tier']->value,
            'reasons' => json_encode($row['reasons']),
            'needs_decision' => $row['needs_decision'],
            'urgent' => $row['urgent'],
            'has_photo' => $row['has_photo'],
            'photo_score' => $row['photo_score'],
            'trait_match' => $row['trait_match'],
            'comparison_id' => $row['comparison_id'],
            'best_lost_media_id' => $row['best_lost_media_id'],
            'best_counterpart_media_id' => $row['best_counterpart_media_id'],
            'distance_km' => $row['distance_km'],
            'occurred_at' => $row['occurred_at'],
            'counterpart_updated_at' => $row['counterpart_updated_at'],
            'details' => $row['details'] === null ? null : json_encode($row['details']),
        ];
    }

    /**
     * What the whole scan of this pass found, for the summary: every post in
     * the window, not only the ones stored again. A post counts once under
     * each strict reason it carries. Photo and traits counts come from the
     * items themselves (see CaseReviewProgress).
     *
     * @param  Collection<int, ShowcaseCandidate>  $universe
     * @return array<string, mixed>
     */
    private function stats(LostPet $lostPet, Collection $universe, BoundingBox $box, int $radius, bool $hasLooks): array
    {
        $byReason = array_fill_keys(array_map(
            fn (CaseReviewReason $reason): string => $reason->value,
            array_filter(CaseReviewReason::cases(), fn (CaseReviewReason $reason): bool => $reason->isStrict()),
        ), 0);

        foreach ($universe as $candidate) {
            foreach ($this->strictReasons($lostPet, $candidate, $box, $radius) as $reason) {
                $byReason[$reason['code']]++;
            }
        }

        return [
            'scanned' => $universe->count(),
            'found' => $universe->where('kind', PetPostKind::Found)->count(),
            'seen' => $universe->where('kind', PetPostKind::Seen)->count(),
            'by_reason' => $byReason,
            'lost_has_photo_vectors' => $hasLooks,
        ];
    }
}
