<?php

namespace App\Services\Exchange;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Comparison\CaseMatchSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Answers a partner's POST /search: their case, scored by our own engine
 * ({@see CaseMatchSearch}) against our cases shared with partners.
 *
 * Results carry no photos: the partner asks for those separately, for the
 * few it wants.
 */
class ExchangeSearch
{
    public function __construct(
        private CaseMatchSearch $matches,
        private MeidamDocumentBuilder $builder,
    ) {}

    /**
     * @param  array<string, mixed>  $document  a valid MEIDAM-AR document carrying one case
     * @return list<array{score: int, breakdown: array{physical: int, distance_km?: float, days_apart: int}, document: array<string, mixed>}>
     */
    public function search(array $document): array
    {
        $key = $this->caseKey($document);
        $kind = PetPostKind::from(Str::before((string) $key, '_pet'));
        $case = $document[$key];

        return $this->matches
            ->search($kind, $this->pet($document['pet']), Carbon::parse($case[$kind->dateColumn()]), $case['location'], fn (Builder $query) => $query->sharedWithPartners())
            ->map(fn (array $match): ?array => $this->candidate($match))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The case key a document carries: lost_pet, found_pet or seen_pet.
     *
     * @param  array<string, mixed>  $document
     */
    public function caseKey(array $document): ?string
    {
        return Arr::first(['lost_pet', 'found_pet', 'seen_pet'], fn (string $key): bool => isset($document[$key]));
    }

    /**
     * The partner's pet as an unsaved model, so our engine scores it like any
     * pet of ours. Photos never reach the model: the engine compares traits.
     *
     * @param  array<string, mixed>  $traits
     */
    private function pet(array $traits): Pet
    {
        return (new Pet)->forceFill(Arr::only(Arr::except($traits, 'photos'), (new Pet)->getFillable()));
    }

    /**
     * @param  array{post: LostPet|FoundPet|SeenPet, score: int, physical: int, distance_km: float|null, days_apart: int}  $match
     * @return array{score: int, breakdown: array{physical: int, distance_km?: float, days_apart: int}, document: array<string, mixed>}|null
     */
    private function candidate(array $match): ?array
    {
        $document = $this->builder->build($match['post'], withPhotos: false);

        if ($document === null) {
            return null;
        }

        return [
            'score' => $match['score'],
            'breakdown' => array_filter([
                'physical' => $match['physical'],
                'distance_km' => $match['distance_km'],
                'days_apart' => $match['days_apart'],
            ], fn (mixed $value): bool => $value !== null),
            'document' => $document,
        ];
    }
}
