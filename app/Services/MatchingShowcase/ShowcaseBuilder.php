<?php

namespace App\Services\MatchingShowcase;

use App\Actions\EmbedPetPhotos;
use App\Actions\ScorePhotoSimilarity;
use App\Enums\PetPostKind;
use App\Models\LostPet;
use App\Models\MatchingShowcase;
use App\Models\PetComparison;
use App\Models\PetPhotoSimilarity;
use App\Models\PetSightseeing;
use App\Models\Vote;
use App\Services\Process\PetCompare\PetCompare;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Replays, for one lost case, the funnel the matching engine walks: every
 * found and seen post published around the loss, cut by species and sex, by
 * date, by search area, by physical traits and finally by photo similarity.
 *
 * Stages 1–3 apply the same filters the engine queries with (see
 * ProcessPetComparisonsJob and SightingScanner). The traits stage reads the
 * engine's stored score and only falls back to running the same PetCompare
 * code when a pair was never scored. Each stage only ever filters the
 * survivors of the previous one, so the funnel can never grow.
 *
 * The photo stage is the only one that can spend: candidates without a photo
 * score get one through ScorePhotoSimilarity (pay-once embeddings), up to
 * `biz.matching_showcase.max_photo_pairs` per build.
 */
class ShowcaseBuilder
{
    public const SNAPSHOT_VERSION = 4;

    /**
     * Votes replayed per tile; a busy comparison does not flood the board.
     */
    public const MAX_VOTES_PER_TILE = 12;

    public const STAGES = ['species', 'sex', 'dates', 'radius', 'traits', 'photo'];

    public function __construct(
        private readonly CandidateFunnel $funnel,
        private readonly ScorePhotoSimilarity $scorePhotoSimilarity,
        private readonly EmbedPetPhotos $embedder,
        private readonly MatchingSettings $settings,
    ) {}

    /**
     * `$untilToday` stretches the window past `window_days_after` up to now,
     * for an owner following a long search (SearchReport).
     */
    public function build(LostPet $lostPet, bool $spend = true, bool $untilToday = false): ShowcaseResult
    {
        $lostPet->loadMissing(['location', 'petable.tags']);
        $lostPhoto = $this->guard($lostPet);

        [$from, $to] = $this->funnel->window($lostPet, $untilToday);
        $radius = $this->funnel->radius($lostPet, $to);
        $candidates = $this->funnel->universe($from, $to);

        $this->applySpeciesStage($lostPet, $candidates);
        $lookAlikesAnywhere = $this->scoreLooks($lostPet, $candidates, $spend);
        $this->applySexStage($lostPet, $candidates);
        $this->applyDatesStage($lostPet, $candidates);
        $this->applyRadiusStage($lostPet, $candidates, $radius);
        $this->applyTraitsStage($lostPet, $candidates, $radius);
        $photoPairsScored = $this->applyPhotoStage($lostPet, $candidates, $spend);

        $survivors = $candidates->filter->survives()
            ->sortByDesc(fn (ShowcaseCandidate $candidate): float => $candidate->photoScore ?? 0)
            ->values();
        $finalists = $survivors->take(max(1, (int) config('biz.matching_showcase.max_finalists')));

        $tiles = $this->sampleTiles($candidates, $finalists);
        $counts = $this->counts($candidates);
        $arrivals = $candidates->filter(fn (ShowcaseCandidate $candidate): bool => $this->arrivedAfter($lostPet, $candidate));
        $publishable = $survivors->count() >= (int) config('biz.matching_showcase.min_finalists');

        $mediaIds = collect([$lostPhoto['media_id']]);
        $postRefs = collect([MatchingShowcase::postRef(PetPostKind::Lost->value, $lostPet->id)]);
        $votes = $this->votesByCandidate($lostPet, $tiles->pluck('candidate'));

        $tilePayload = $tiles->map(function (array $tile) use ($lostPet, $radius, $finalists, $mediaIds, $postRefs, $votes): array {
            /** @var ShowcaseCandidate $candidate */
            $candidate = $tile['candidate'];
            $mediaIds->push($tile['picture']['media_id']);
            $postRefs->push($candidate->ref());

            $finalistIndex = $finalists->search(fn (ShowcaseCandidate $finalist): bool => $finalist === $candidate);

            return [
                'k' => $candidate->kind->value,
                'p' => $tile['picture']['url'],
                'd' => $this->dayOffset($lostPet, $candidate->post->created_at ?? $lostPet->lost_at),
                'o' => $candidate->out,
                'v' => $candidate->lookScore === null ? null : (int) round($candidate->lookScore * 100),
                't' => $candidate->traitMatch,
                's' => $candidate->photoScore === null ? null : (int) round($candidate->photoScore * 100),
                ...$this->position($lostPet, $candidate, $radius),
                'f' => $finalistIndex === false ? null : $finalistIndex,
                'a' => $this->arrivedAfter($lostPet, $candidate),
                'u' => $votes->get($candidate->ref(), []),
            ];
        })->values();

        $finalistPayload = $finalists->map(function (ShowcaseCandidate $candidate) use ($lostPet, $mediaIds, $postRefs): array {
            $picture = $this->funnel->picture($candidate->post);
            $mediaIds->push($picture['media_id'] ?? null);
            $postRefs->push($candidate->ref());

            return [
                'kind' => $candidate->kind->value,
                'photo' => $picture['url'] ?? null,
                'photo_score' => (int) round(($candidate->photoScore ?? 0) * 100),
                'trait_score' => (int) $candidate->traitMatch,
                'distance_km' => $candidate->distanceKm === null ? null : max(1, (int) round($candidate->distanceKm)),
                'days_after' => $candidate->occurredAt() === null ? null : max(0, $this->dayOffset($lostPet, $candidate->occurredAt())),
                'arrived_after' => $this->arrivedAfter($lostPet, $candidate),
                'url' => $this->comparisonUrl($candidate),
            ];
        })->values();

        $snapshot = [
            'version' => self::SNAPSHOT_VERSION,
            'publishable' => $publishable,
            'built_at' => now()->toIso8601String(),
            'lost' => [
                'name' => $this->petName($lostPet),
                'species' => $lostPet->species,
                'female' => $lostPet->gender === Gender::FEMALE->value,
                'photo' => $lostPhoto['url'],
                'lost_on' => $lostPet->lost_at->translatedFormat('j \d\e F \d\e Y'),
                'date' => $lostPet->lost_at->toDateString(),
                'published_day' => $this->publishedDay($lostPet),
                'url' => $lostPet->petable ? route('pet.profile', $lostPet->petable) : null,
            ],
            'window' => [
                'start_day' => $this->dayOffset($lostPet, $from),
                'end_day' => $this->dayOffset($lostPet, $to),
            ],
            'radius_km' => $radius,
            'counts' => $counts,
            'counts_after' => $this->counts($arrivals),
            'look_threshold' => (int) round((float) config('biz.matching_showcase.min_photo_score') * 100),
            'stages' => ShowcaseCaptions::stages($counts, $this->petName($lostPet), $lostPet->gender === Gender::FEMALE->value, $radius, $survivors->count() - $finalists->count(), $lookAlikesAnywhere),
            'per_day' => $this->perDay($lostPet, $candidates, $from, $to),
            'arrival_captions' => ShowcaseCaptions::arrivals($counts['universe'] - $arrivals->count(), $arrivals->count(), $this->petName($lostPet), $lostPet->gender === Gender::FEMALE->value),
            'per_day_after' => $this->perDay($lostPet, $arrivals, $from, $to),
            'tiles' => $tilePayload->all(),
            'finalists' => $finalistPayload->all(),
        ];

        return new ShowcaseResult(
            $snapshot,
            $this->warnings($lostPet, $candidates, $photoPairsScored, $spend, $publishable),
            $mediaIds->filter()->unique()->values()->all(),
            $postRefs->unique()->values()->all(),
            $photoPairsScored,
        );
    }

    /**
     * Candidates that reach the photo stage without a photo score yet: what a
     * real build would pay to embed, capped like the build itself.
     */
    public function pendingPhotoPairs(LostPet $lostPet): int
    {
        $lostPet->loadMissing(['location', 'petable.tags']);
        $this->guard($lostPet);

        [$from, $to] = $this->funnel->window($lostPet);
        $radius = $this->funnel->radius($lostPet, $to);
        $candidates = $this->funnel->universe($from, $to);

        $this->applySpeciesStage($lostPet, $candidates);
        $this->applySexStage($lostPet, $candidates);
        $this->applyDatesStage($lostPet, $candidates);
        $this->applyRadiusStage($lostPet, $candidates, $radius);
        $this->applyTraitsStage($lostPet, $candidates, $radius);

        $survivors = $candidates->filter->survives();
        $known = $this->funnel->storedPhotoScores($lostPet, $survivors)->map(fn (PetPhotoSimilarity $row): float => (float) $row->score);

        return min(
            $survivors->reject(fn (ShowcaseCandidate $candidate): bool => $known->has($candidate->ref()))->count(),
            (int) config('biz.matching_showcase.max_photo_pairs'),
        );
    }

    /**
     * @return array{url: string, media_id: int|null}
     */
    private function guard(LostPet $lostPet): array
    {
        if ($lostPet->petable === null) {
            throw new ShowcaseNotBuildable('La publicación no tiene una mascota asociada.');
        }

        if (data_get($lostPet, 'location.lat') === null || data_get($lostPet, 'location.lng') === null) {
            throw new ShowcaseNotBuildable('La publicación no tiene ubicación geolocalizada.');
        }

        if ($lostPet->petable->hasInvalidPhoto()) {
            throw new ShowcaseNotBuildable('La foto de la mascota está marcada como inválida, así que no se puede mostrar.');
        }

        $picture = $this->funnel->picture($lostPet);

        if ($picture !== null) {
            return $picture;
        }

        if ($lostPet->petable->allPhotos()->isNotEmpty()) {
            throw new ShowcaseNotBuildable('Todas las fotos de la mascota están reservadas o son internas. Para usarla como vitrina, marcá al menos una como pública en Revisión de fotos.');
        }

        throw new ShowcaseNotBuildable('La mascota no tiene ninguna foto, ni en la galería ni guardada con el formato anterior.');
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     */
    private function applySpeciesStage(LostPet $lostPet, Collection $candidates): void
    {
        $this->discard($candidates, 'species', fn (ShowcaseCandidate $candidate): bool => $this->funnel->rejectsSpecies($lostPet, $candidate));
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     */
    private function applySexStage(LostPet $lostPet, Collection $candidates): void
    {
        $this->discard($candidates, 'sex', fn (ShowcaseCandidate $candidate): bool => $this->funnel->rejectsSex($lostPet, $candidate));
    }

    /**
     * "If we only looked at the photos": how alike every same-species post
     * looks, anywhere in the country, before sex, dates or distance rule any
     * out. Discards nothing. Uses only photo vectors already stored, so the
     * nationwide set costs nothing; the lost pet's own photos are embedded
     * (pay-once) when the build may spend.
     *
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @return int|null same-species posts that look alike; null when the lost pet has no photo vector to compare
     */
    private function scoreLooks(LostPet $lostPet, Collection $candidates, bool $spend): ?int
    {
        if ($spend) {
            try {
                $this->embedder->execute($lostPet->petable);
            } catch (Throwable $e) {
                logger()->warning("Matching showcase lost pet embedding failed: LOST_PET_ID='{$lostPet->id}' ERROR='{$e->getMessage()}'");
            }
        }

        $sameSpecies = $candidates->filter->survives();

        if (! $this->funnel->scoreLooks($lostPet, $sameSpecies)) {
            return null;
        }

        $minimum = (float) config('biz.matching_showcase.min_photo_score');

        return $sameSpecies->filter(fn (ShowcaseCandidate $candidate): bool => $candidate->lookScore !== null && $candidate->lookScore >= $minimum)->count();
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     */
    private function applyDatesStage(LostPet $lostPet, Collection $candidates): void
    {
        $this->discard($candidates, 'dates', fn (ShowcaseCandidate $candidate): bool => $this->funnel->rejectsDates($lostPet, $candidate));
    }

    /**
     * The engine narrows by a square box around the loss, so the showcase does
     * too; distances are kept for the cards and the drawing.
     *
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     */
    private function applyRadiusStage(LostPet $lostPet, Collection $candidates, int $radius): void
    {
        $box = $this->funnel->box($lostPet, $radius);

        $this->discard($candidates, 'radius', fn (ShowcaseCandidate $candidate): bool => $this->funnel->rejectsRadius($lostPet, $candidate, $box));
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     */
    private function applyTraitsStage(LostPet $lostPet, Collection $candidates, int $radius): void
    {
        $survivors = $candidates->filter->survives();

        $stored = $this->funnel->storedMatches($lostPet, $survivors);
        $threshold = $this->settings->comparisonThreshold;

        $survivors->each(function (ShowcaseCandidate $candidate) use ($lostPet, $stored, $radius, $threshold): void {
            $row = $stored->get($candidate->ref());

            if ($row !== null) {
                $candidate->traitScore = (int) $row['score'];
                $candidate->traitMatch = (int) $row['match'];
                $candidate->comparisonId = (int) $row['id'];
            } else {
                [$candidate->traitScore, $candidate->traitMatch] = $this->funnel->computeMatch($lostPet, $candidate, $radius);
                $candidate->traitComputed = true;
            }

            if ($candidate->traitScore < $threshold) {
                $candidate->out = 'traits';
            }
        });
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @return int pairs scored (and possibly paid for) during this build
     */
    private function applyPhotoStage(LostPet $lostPet, Collection $candidates, bool $spend): int
    {
        $survivors = $candidates->filter->survives();
        $known = $this->funnel->storedPhotoScores($lostPet, $survivors)->map(fn (PetPhotoSimilarity $row): float => (float) $row->score);
        $budget = $spend ? (int) config('biz.matching_showcase.max_photo_pairs') : 0;
        $scored = 0;
        $minimum = (float) config('biz.matching_showcase.min_photo_score');

        foreach ($survivors as $candidate) {
            $score = $known->get($candidate->ref());

            if ($score === null && $scored < $budget) {
                $scored++;
                $score = $this->scorePhotos($lostPet, $candidate);
            }

            $candidate->photoScore = $score;

            if ($score === null || $score < $minimum) {
                $candidate->out = 'photo';
            }
        }

        return $scored;
    }

    private function scorePhotos(LostPet $lostPet, ShowcaseCandidate $candidate): ?float
    {
        $candidate->post->loadMissing('petable');

        try {
            return $this->scorePhotoSimilarity->execute($lostPet, $candidate->post)?->score;
        } catch (Throwable $e) {
            logger()->warning("Matching showcase photo score failed: LOST_PET_ID='{$lostPet->id}' REF='{$candidate->ref()}' ERROR='{$e->getMessage()}'");

            return null;
        }
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @param  callable(ShowcaseCandidate): bool  $rejects
     */
    private function discard(Collection $candidates, string $stage, callable $rejects): void
    {
        $candidates->filter->survives()->each(function (ShowcaseCandidate $candidate) use ($stage, $rejects): void {
            if ($rejects($candidate)) {
                $candidate->out = $stage;
            }
        });
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @return array<string, int> survivors after each stage, the universe first
     */
    private function counts(Collection $candidates): array
    {
        $counts = ['universe' => $candidates->count()];
        $remaining = $counts['universe'];

        foreach (self::STAGES as $stage) {
            $remaining -= $candidates->where('out', $stage)->count();
            $counts[$stage] = $remaining;
        }

        return $counts;
    }

    /**
     * A thumbnail sample of the universe, in proportion to where each post
     * dropped out, so the cloud thins the way the real numbers do. Every
     * finalist is in it; posts without a public photo cannot be drawn.
     *
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @param  Collection<int, ShowcaseCandidate>  $finalists
     * @return Collection<int, array{candidate: ShowcaseCandidate, picture: array{url: string, media_id: int|null}}>
     */
    private function sampleTiles(Collection $candidates, Collection $finalists): Collection
    {
        $tiles = collect();

        foreach ($finalists as $finalist) {
            $picture = $this->funnel->picture($finalist->post, tile: true);

            if ($picture !== null) {
                $tiles->push(['candidate' => $finalist, 'picture' => $picture]);
            }
        }

        $buckets = $candidates
            ->reject(fn (ShowcaseCandidate $candidate): bool => $finalists->contains($candidate))
            ->groupBy(fn (ShowcaseCandidate $candidate): string => $candidate->out ?? 'kept');

        $slots = max(0, (int) config('biz.matching_showcase.max_tiles') - $tiles->count());

        foreach (ShowcaseSampler::quotas($buckets->map->count()->all(), $slots) as $bucket => $quota) {
            $picked = 0;

            foreach (ShowcaseSampler::stableOrder($buckets[$bucket], fn (ShowcaseCandidate $candidate): string => $candidate->ref()) as $candidate) {
                if ($picked >= $quota) {
                    break;
                }

                $picture = $this->funnel->picture($candidate->post, tile: true);

                if ($picture !== null) {
                    $tiles->push(['candidate' => $candidate, 'picture' => $picture]);
                    $picked++;
                }
            }
        }

        return $tiles;
    }

    /**
     * Where the post sits relative to the loss, in units of the search radius,
     * snapped to a coarse grid first so no address can be read back from it.
     *
     * @return array{x: float, y: float}
     */
    private function position(LostPet $lostPet, ShowcaseCandidate $candidate, int $radius): array
    {
        $grid = max(0.1, (float) config('biz.matching_showcase.grid_km'));
        $location = $candidate->post->location;

        $eastKm = ($location->lng - $lostPet->location->lng) * 111.0 * cos(deg2rad($lostPet->location->lat));
        $northKm = ($location->lat - $lostPet->location->lat) * 111.0;

        $snap = fn (float $km): float => round($km / $grid) * $grid;
        $clamp = fn (float $value): float => round(max(-3.0, min(3.0, $value)), 3);

        return [
            'x' => $clamp($snap($eastKm) / $radius),
            'y' => $clamp(-$snap($northKm) / $radius),
        ];
    }

    /**
     * Posts published per day across the window, for the still version of the
     * timeline.
     *
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @return array<int, int>
     */
    private function perDay(LostPet $lostPet, Collection $candidates, Carbon $from, Carbon $to): array
    {
        $start = $this->dayOffset($lostPet, $from);
        $days = array_fill(0, $this->dayOffset($lostPet, $to) - $start + 1, 0);

        foreach ($candidates as $candidate) {
            $index = $this->dayOffset($lostPet, $candidate->post->created_at ?? $lostPet->lost_at) - $start;

            if (isset($days[$index])) {
                $days[$index]++;
            }
        }

        return $days;
    }

    /**
     * Whole days between the loss date and the given moment; the loss day is 0.
     */
    /**
     * Whether the post went up after the lost post did: the engine crossed it
     * with the case as it arrived, instead of finding it already published.
     */
    private function arrivedAfter(LostPet $lostPet, ShowcaseCandidate $candidate): bool
    {
        $published = $lostPet->created_at;
        $arrived = $candidate->post->created_at;

        return $published !== null && $arrived !== null && $arrived->gt($published);
    }

    /**
     * When the lost post went up, in days (with the hour as a fraction) from
     * the start of the day of the loss, so the timeline can mark it.
     */
    private function publishedDay(LostPet $lostPet): ?float
    {
        if ($lostPet->created_at === null) {
            return null;
        }

        return $this->dayFraction($lostPet, $lostPet->created_at);
    }

    /**
     * Days, with the hour as a fraction, from the start of the day of the loss.
     */
    private function dayFraction(LostPet $lostPet, CarbonInterface $moment): float
    {
        return round(($moment->getTimestamp() - $lostPet->lost_at->copy()->startOfDay()->getTimestamp()) / 86400, 3);
    }

    /**
     * The community votes cast on each tile's comparison with the case, as
     * `[day, +1|-1]` in the order they came, so the board can float them up
     * (or down) as the timeline reaches them. One query per pair table, only
     * for the sampled tiles the engine had already compared.
     *
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @return Collection<string, list<array{0: float, 1: int}>>
     */
    private function votesByCandidate(LostPet $lostPet, Collection $candidates): Collection
    {
        $compared = $candidates->filter(fn (ShowcaseCandidate $candidate): bool => $candidate->comparisonId !== null);
        $refs = collect();

        foreach ([PetPostKind::Found->value => PetComparison::class, PetPostKind::Seen->value => PetSightseeing::class] as $kind => $model) {
            $byComparison = $compared
                ->filter(fn (ShowcaseCandidate $candidate): bool => $candidate->kind->value === $kind)
                ->mapWithKeys(fn (ShowcaseCandidate $candidate): array => [$candidate->comparisonId => $candidate->ref()]);

            if ($byComparison->isEmpty()) {
                continue;
            }

            Vote::query()
                ->where('votable_type', (new $model)->getMorphClass())
                ->whereIn('votable_id', $byComparison->keys())
                ->whereNotNull('created_at')
                ->orderBy('created_at')
                ->get(['votable_id', 'vote_type', 'created_at'])
                ->groupBy('votable_id')
                ->each(function (Collection $rows, int $comparisonId) use ($lostPet, $byComparison, $refs): void {
                    $refs->put($byComparison[$comparisonId], $rows
                        ->take(self::MAX_VOTES_PER_TILE)
                        ->map(fn (Vote $vote): array => [$this->dayFraction($lostPet, $vote->created_at), $vote->isUp() ? 1 : -1])
                        ->values()
                        ->all());
                });
        }

        return $refs;
    }

    private function dayOffset(LostPet $lostPet, CarbonInterface $moment): int
    {
        return (int) floor(($moment->copy()->startOfDay()->getTimestamp() - $lostPet->lost_at->copy()->startOfDay()->getTimestamp()) / 86400);
    }

    private function comparisonUrl(ShowcaseCandidate $candidate): ?string
    {
        if ($candidate->comparisonId === null) {
            return null;
        }

        return $candidate->kind === PetPostKind::Found
            ? route('pet.matches.show', $candidate->comparisonId)
            : route('pet.sightseeings.show', $candidate->comparisonId);
    }

    private function petName(LostPet $lostPet): string
    {
        return trim((string) ($lostPet->petable?->name ?: $lostPet->pet_name)) ?: 'esta mascota';
    }

    /**
     * @param  Collection<int, ShowcaseCandidate>  $candidates
     * @return array<int, string>
     */
    private function warnings(LostPet $lostPet, Collection $candidates, int $photoPairsScored, bool $spend, bool $publishable): array
    {
        $warnings = [];
        $threshold = $this->settings->comparisonThreshold;
        $reachedTraits = $candidates->whereNotNull('traitScore');

        $keptRefs = $reachedTraits->map->ref()->flip();
        $outside = PetComparison::query()->where('lost_pet_id', $lostPet->id)->where('score', '>=', $threshold)->pluck('found_pet_id')
            ->map(fn (int $id): string => "found:{$id}")
            ->merge(PetSightseeing::query()->where('lost_pet_id', $lostPet->id)->where('score', '>=', $threshold)->pluck('seen_pet_id')
                ->map(fn (int $id): string => "seen:{$id}"))
            ->reject(fn (string $ref): bool => $keptRefs->has($ref))
            ->count();

        if ($outside > 0) {
            $warnings[] = "{$outside} pares que el motor guardó por encima del umbral quedaron fuera antes de la etapa de rasgos (fuera de la ventana de fechas o del área actual de búsqueda).";
        }

        $computed = $reachedTraits->where('traitComputed', true)->count();

        if ($computed > 0) {
            $warnings[] = "{$computed} pares no tenían puntaje guardado del motor (nunca se puntuaron, o se borraron al cerrarse alguno de los casos); se calcularon con el mismo algoritmo al armar la vitrina.";
        }

        $unscored = $candidates->where('out', 'photo')->whereNull('photoScore')->count();

        if ($unscored > 0) {
            $warnings[] = $spend
                ? "{$unscored} candidatos quedaron sin puntaje de foto (sin foto comparable o tope de {$photoPairsScored} pares por armado alcanzado)."
                : "{$unscored} candidatos quedaron sin puntaje de foto porque el armado no tenía permitido gastar.";
        }

        $lookAlikes = $candidates->filter->survives()->count();

        if (! $publishable) {
            $warnings[] = 'Caso poco ilustrativo: menos de '.config('biz.matching_showcase.min_finalists').' candidatos superan el parecido en foto, no se puede publicar.';
        } elseif ($lookAlikes === 0) {
            $warnings[] = 'Ninguna foto parecida todavía: mientras el caso siga activo, la página muestra la búsqueda en curso.';
        }

        return $warnings;
    }
}
