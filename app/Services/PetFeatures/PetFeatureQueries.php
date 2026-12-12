<?php

namespace App\Services\PetFeatures;

use App\Enums\PetFeatureSide;
use App\Enums\PetPostKind;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Services\PhotoSimilarity\VectorCodec;
use Illuminate\Support\Carbon;

/**
 * Builds the two kinds of staff search: señas typed as free text, and "señas
 * parecidas" seeded by one pet's own features.
 */
class PetFeatureQueries
{
    /**
     * Area a case-seeded search covers by default around the case.
     */
    public const PET_RADIUS_KM = 50.0;

    /**
     * Days on each side of the case's date a case-seeded search covers by default.
     */
    public const PET_WINDOW_DAYS = 90;

    public function __construct(private PetFeatureEmbedder $embedder) {}

    /**
     * @param  array<int, PetPostKind>  $kinds
     */
    public function fromText(
        string $text,
        string $species,
        array $kinds,
        ?float $lat = null,
        ?float $lng = null,
        ?float $radiusKm = null,
        ?Carbon $from = null,
        ?Carbon $until = null,
        bool $includeClosed = false,
    ): PetFeatureQuery {
        $phrases = PetFeatureSearch::splitPhrases($text);
        $vectors = $this->embedder->embedPhrases($phrases) ?? [];

        return new PetFeatureQuery(
            phrases: array_map(fn (string $phrase, int $index): array => [
                'text' => $phrase,
                'region' => null,
                'side' => $this->sideIn($phrase),
                'vector' => $vectors[$index] ?? null,
            ], $phrases, array_keys($phrases)),
            species: $species,
            kinds: $kinds,
            lat: $lat,
            lng: $lng,
            radiusKm: $radiusKm,
            from: $from,
            until: $until,
            includeClosed: $includeClosed,
        );
    }

    /**
     * Case-seeded: the pet's own searchable features against the other side
     * (or every side, to spot duplicates), around its place and date unless
     * staff widen it.
     */
    public function fromPet(Pet $pet, bool $everywhere = false, bool $sameSide = false, bool $includeClosed = false): PetFeatureQuery
    {
        $post = $pet->getCasePost();
        $kind = $post?->kind() ?? PetPostKind::Lost;
        $location = $post?->location;
        $date = $post?->occurredAt();
        $narrow = ! $everywhere;

        $phrases = $pet->identifyingMarks()
            ->searchable()
            ->get()
            ->map(fn (PetFeature $feature): array => [
                'text' => $feature->text,
                'region' => $feature->region,
                'side' => $feature->side,
                'vector' => $feature->vector !== null ? VectorCodec::decode($feature->vector) : null,
            ])
            ->all();

        return new PetFeatureQuery(
            phrases: $phrases,
            species: (string) $pet->species,
            kinds: $sameSide ? PetPostKind::cases() : $kind->counterparts(),
            lat: $narrow && $location?->hasCoordinates() ? (float) $location->lat : null,
            lng: $narrow && $location?->hasCoordinates() ? (float) $location->lng : null,
            radiusKm: $narrow && $location?->hasCoordinates() ? self::PET_RADIUS_KM : null,
            from: $narrow && $date !== null ? $date->copy()->subDays(self::PET_WINDOW_DAYS) : null,
            until: $narrow && $date !== null ? $date->copy()->addDays(self::PET_WINDOW_DAYS) : null,
            includeClosed: $includeClosed,
            excludePetId: (int) $pet->getKey(),
        );
    }

    private function sideIn(string $phrase): ?PetFeatureSide
    {
        $left = preg_match('/\bizquierd[oa]s?\b/u', $phrase) === 1;
        $right = preg_match('/\bderech[oa]s?\b/u', $phrase) === 1;

        return match (true) {
            $left && $right => PetFeatureSide::Both,
            $left => PetFeatureSide::Left,
            $right => PetFeatureSide::Right,
            default => null,
        };
    }
}
