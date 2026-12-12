<?php

namespace App\Services\MatchingShowcase;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Services\Media\MediaGate;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\Process\Geo\BoundingBox;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\Geo\RadiusCalc;
use App\Services\Process\PetCompare\PetCompare;
use App\Utils\Enums\Gender;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * The rules the matching engine narrows a lost case's counterparts with, in
 * one place, so every replay of the funnel (the showcase on /como-funciona and
 * the owner's "Repaso caso por caso") cuts exactly like the engine does.
 *
 * Species, sex and the search box mirror the queries in FoundPetScanner and
 * SightingScanner; the traits score is the engine's stored one, or the same
 * PetCompare code when a pair was never scored.
 */
class CandidateFunnel
{
    /**
     * Pet ids whose photo vectors are loaded at once when scoring looks.
     */
    private const VECTOR_CHUNK = 300;

    public function __construct(
        private readonly PetCompare $petCompare,
        private readonly DistanceCalc $distanceCalc,
        private readonly RadiusCalc $radiusCalc,
        private readonly MediaGate $mediaGate,
    ) {}

    /**
     * `$untilToday` stretches the window past `window_days_after` up to now.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function window(LostPet $lostPet, bool $untilToday = false): array
    {
        $from = $lostPet->lost_at->copy()->startOfDay()->subDays((int) config('biz.matching_showcase.window_days_before'));
        $to = $untilToday
            ? now()
            : $lostPet->lost_at->copy()->endOfDay()->addDays((int) config('biz.matching_showcase.window_days_after'));

        return [$from, $to->min(now())];
    }

    public function radius(LostPet $lostPet, Carbon $to): int
    {
        return $this->radiusCalc->determine($lostPet, (int) config('biz.matching_showcase.default_radius_km'), $to);
    }

    /**
     * Every found and seen post published in the window: only the geolocated
     * ones (all the engine can place) unless `$withUnplaced` asks for the
     * rest too.
     *
     * @param  array<int, string>  $extraColumns
     * @return Collection<int, ShowcaseCandidate>
     */
    public function universe(Carbon $from, Carbon $to, array $extraColumns = [], bool $withUnplaced = false): Collection
    {
        $columns = ['id', 'token', 'species', 'gender', 'created_at', 'location_id', 'petable_id', 'petable_type', ...$extraColumns];

        return collect([PetPostKind::Found, PetPostKind::Seen])
            ->flatMap(fn (PetPostKind $kind): Collection => $kind->modelClass()::query()
                ->whereBetween('created_at', [$from, $to])
                ->when(! $withUnplaced, fn ($posts) => $posts->whereHas('location', fn ($query) => $query->whereNotNull('lat')->whereNotNull('lng')))
                ->with('location:id,lat,lng')
                ->get([...$columns, $kind->dateColumn()])
                ->toBase()
                ->map(function ($post) use ($kind): ShowcaseCandidate {
                    /** @var FoundPet|SeenPet $post */
                    return new ShowcaseCandidate($kind, $post);
                }))
            ->values();
    }

    public function rejectsSpecies(LostPet $lostPet, ShowcaseCandidate $candidate): bool
    {
        return $candidate->post->species !== $lostPet->species;
    }

    /**
     * The same sex, or an undetermined one, exactly as the engine queries.
     */
    public function rejectsSex(LostPet $lostPet, ShowcaseCandidate $candidate): bool
    {
        return ! in_array($candidate->post->gender, [$lostPet->gender, Gender::UNDETERMINED->value], true);
    }

    public function earliestDate(LostPet $lostPet): Carbon
    {
        return $lostPet->lost_at->copy()->subDays((int) config('biz.matching_showcase.date_margin_days'));
    }

    public function rejectsDates(LostPet $lostPet, ShowcaseCandidate $candidate): bool
    {
        return $candidate->occurredAt() === null || $candidate->occurredAt()->lt($this->earliestDate($lostPet));
    }

    public function box(LostPet $lostPet, int $radius): BoundingBox
    {
        return BoundingBox::around($lostPet->location->lat, $lostPet->location->lng, $radius);
    }

    /**
     * Measures the distance onto the candidate, and tells whether it falls
     * outside the square box the engine narrows by.
     */
    public function isPlaced(ShowcaseCandidate $candidate): bool
    {
        return data_get($candidate->post, 'location.lat') !== null && data_get($candidate->post, 'location.lng') !== null;
    }

    public function rejectsRadius(LostPet $lostPet, ShowcaseCandidate $candidate, BoundingBox $box): bool
    {
        $location = $candidate->post->location;
        $candidate->distanceKm = (float) $this->distanceCalc->calculate($lostPet->location->lat, $lostPet->location->lng, $location->lat, $location->lng);

        return abs($location->lat - $box->latitude) > $box->latitudeDelta
            || abs($location->lng - $box->longitude) > $box->longitudeDelta;
    }

    /**
     * Writes onto each candidate how alike its photos look to the lost pet's,
     * by stored vectors alone (no spending), loading vectors in chunks so a
     * long window never holds them all in memory.
     *
     * @param  Collection<array-key, ShowcaseCandidate>  $candidates
     * @return bool false when the lost pet has no photo vector to compare
     */
    public function scoreLooks(LostPet $lostPet, Collection $candidates): bool
    {
        $model = (string) config('biz.photo_similarity.embedding_model');
        $lostVectors = $this->vectorsFor([(int) $lostPet->petable_id], $model)->get((int) $lostPet->petable_id, collect());

        if ($lostVectors->isEmpty()) {
            return false;
        }

        $byPet = $candidates->groupBy(fn (ShowcaseCandidate $candidate): int => (int) $candidate->post->petable_id);

        foreach ($byPet->keys()->chunk(self::VECTOR_CHUNK) as $petIds) {
            $vectors = $this->vectorsFor($petIds->values()->all(), $model);

            foreach ($vectors as $petId => $theirs) {
                $best = -1.0;

                foreach ($lostVectors as $mine) {
                    foreach ($theirs as $vector) {
                        $best = max($best, VectorCodec::cosine($mine, $vector));
                    }
                }

                foreach ($byPet->get($petId, collect()) as $candidate) {
                    $candidate->lookScore = max(0.0, $best);
                }
            }
        }

        return true;
    }

    /**
     * @param  array<int, int>  $petIds
     * @return Collection<int, Collection<int, array<int, float>>> vectors by pet id
     */
    public function vectorsFor(array $petIds, string $model): Collection
    {
        if ($petIds === []) {
            return collect();
        }

        return PetPhotoEmbedding::query()
            ->where('model', $model)
            ->whereIn('pet_id', $petIds)
            ->whereNotNull('vector')
            ->get()
            ->toBase()
            ->groupBy('pet_id')
            ->map(fn (Collection $rows): Collection => $rows->map(fn (PetPhotoEmbedding $row): array => $row->vectorValues())->values());
    }

    /**
     * @param  Collection<array-key, ShowcaseCandidate>  $candidates
     * @return Collection<string, array{id: int, score: int, match: int}>
     */
    public function storedMatches(LostPet $lostPet, Collection $candidates): Collection
    {
        $ids = fn (PetPostKind $kind): array => $candidates
            ->filter(fn (ShowcaseCandidate $candidate): bool => $candidate->kind === $kind)
            ->map(fn (ShowcaseCandidate $candidate): int => $candidate->post->getKey())
            ->values()
            ->all();

        $found = PetComparison::query()
            ->where('lost_pet_id', $lostPet->id)
            ->whereIn('found_pet_id', $ids(PetPostKind::Found))
            ->get(['id', 'found_pet_id', 'score', 'match'])
            ->toBase()
            ->mapWithKeys(fn (PetComparison $row): array => ["found:{$row->found_pet_id}" => ['id' => $row->id, 'score' => (int) $row->score, 'match' => (int) $row->match]]);

        $seen = PetSightseeing::query()
            ->where('lost_pet_id', $lostPet->id)
            ->whereIn('seen_pet_id', $ids(PetPostKind::Seen))
            ->get(['id', 'seen_pet_id', 'score', 'match'])
            ->toBase()
            ->mapWithKeys(fn (PetSightseeing $row): array => ["seen:{$row->seen_pet_id}" => ['id' => $row->id, 'score' => (int) $row->score, 'match' => (int) $row->match]]);

        return $found->merge($seen);
    }

    /**
     * @param  Collection<array-key, ShowcaseCandidate>  $candidates
     * @return Collection<string, PetPhotoSimilarity> keyed by candidate ref
     */
    public function storedPhotoScores(LostPet $lostPet, Collection $candidates): Collection
    {
        if ($candidates->isEmpty()) {
            return collect();
        }

        $types = [
            (new FoundPet)->getMorphClass() => PetPostKind::Found->value,
            (new SeenPet)->getMorphClass() => PetPostKind::Seen->value,
        ];

        return PetPhotoSimilarity::query()
            ->where('lost_pet_id', $lostPet->id)
            ->where('model', (string) config('biz.photo_similarity.embedding_model'))
            ->whereIn('counterpart_type', array_keys($types))
            ->whereIn('counterpart_id', $candidates->map(fn (ShowcaseCandidate $candidate): int => $candidate->post->getKey())->unique()->values()->all())
            ->get(['counterpart_type', 'counterpart_id', 'score', 'best_lost_media_id', 'best_counterpart_media_id'])
            ->toBase()
            ->mapWithKeys(fn (PetPhotoSimilarity $row): array => [$types[$row->counterpart_type].':'.$row->counterpart_id => $row])
            ->only($candidates->map->ref()->all());
    }

    /**
     * The engine's raw score (what the comparison threshold gates) and the
     * match percentage shown to people, for a pair it never stored.
     *
     * @return array{0: int, 1: int}
     */
    public function computeMatch(LostPet $lostPet, ShowcaseCandidate $candidate, int $radius): array
    {
        $candidate->post->loadMissing('petable.tags');

        if ($candidate->post->petable === null) {
            return [0, 0];
        }

        try {
            $score = $this->petCompare->getScore($lostPet->petable, $candidate->post->petable, $candidate->distanceKm, $radius);

            return [(int) $score, (int) $this->petCompare->getMatchPercentage($score)];
        } catch (Throwable $e) {
            logger()->warning("Candidate funnel trait score failed: LOST_PET_ID='{$lostPet->id}' REF='{$candidate->ref()}' ERROR='{$e->getMessage()}'");

            return [0, 0];
        }
    }

    /**
     * The picture a stranger may see for a post: its first public gallery
     * photo or, for posts from before the gallery existed, the legacy upload.
     * A pet whose gallery photos are all restricted gets nothing, never the
     * legacy copy, which may well be the same restricted image.
     *
     * A board tile without a generated thumbnail gets no URL (a placeholder)
     * rather than the original upload: a phone loads ~150 tiles at once.
     *
     * @return array{url: string|null, media_id: int|null}|null
     */
    public function picture(LostPet|FoundPet|SeenPet $post, bool $tile = false): ?array
    {
        $post->loadMissing('petable');
        $pet = $post->petable;

        if ($pet === null || $pet->hasInvalidPhoto()) {
            return null;
        }

        $media = $pet->primaryPublicPhoto();

        if ($media !== null) {
            $url = $tile && ! $media->hasGeneratedConversion('thumb') ? null : $this->mediaGate->url($media, 'thumb');

            return ['url' => $url, 'media_id' => $media->getKey()];
        }

        if ($pet->allPhotos()->isNotEmpty()) {
            return null;
        }

        $legacy = $post->getThumbnailURL();

        return $legacy !== null && ! str_starts_with($legacy, 'data:')
            ? ['url' => $legacy, 'media_id' => null]
            : null;
    }
}
