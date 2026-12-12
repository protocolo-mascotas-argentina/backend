<?php

namespace App\Services\PetFeatures;

use App\Actions\ExtractPetFeatures;
use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetPostKind;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Settings\PetFeatureSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Ranks pets by how many of the asked señas particulares they share, for the
 * team only. Never wire this into a page a stranger can reach: a public
 * ranking would let anyone probe for the detail a family uses to check that
 * whoever has their pet is telling the truth.
 *
 * Every candidate passes the gates first (species, kind, status, area, dates).
 * Then each asked phrase is paired with the candidate's closest feature, by
 * embedding when both sides have one and by shared words otherwise. Pets that
 * share more than one seña get a bonus, since two coincidences mean far more
 * than one strong one.
 */
class PetFeatureSearch
{
    /**
     * Cosine at which two phrases count as describing the same seña.
     */
    public const MATCH_COSINE = 0.78;

    /**
     * Cosine under which a pairing is worth nothing; scores scale from here.
     */
    private const COSINE_FLOOR = 0.6;

    /**
     * Share of significant words two phrases need in common when one of them
     * has no vector.
     */
    private const MATCH_WORDS = 0.5;

    private const SIDE_PENALTY = 0.85;

    private const REGION_PENALTY = 0.8;

    private const MULTI_MATCH_BONUS = 0.25;

    private const MAX_RESULTS = 50;

    private const STOPWORDS = ['con', 'del', 'las', 'los', 'una', 'uno', 'que', 'por', 'muy', 'tiene', 'para', 'sus'];

    public function __construct(
        private PetFeatureSettings $settings,
        private PetFeatureInputs $inputs,
    ) {}

    /**
     * @return array{results: Collection<int, array{pet: Pet, score: float, matched: int, pairs: array<int, array{asked: string, found: PetFeature, similarity: float}>}>, candidates: int, capped: bool}
     */
    public function search(PetFeatureQuery $query): array
    {
        if ($query->phrases === []) {
            return ['results' => collect(), 'candidates' => 0, 'capped' => false];
        }

        $cap = max(1, $this->settings->candidateCap);
        $petIds = $this->candidates($query)->limit($cap + 1)->pluck('pets.id')->all();
        $capped = count($petIds) > $cap;
        $petIds = array_slice($petIds, 0, $cap);

        $features = PetFeature::query()
            ->searchable()
            ->whereIn('pet_id', $petIds)
            ->get();

        $orphaned = $this->inputs->orphaned($features);
        $byPet = $features
            ->reject(fn (PetFeature $feature): bool => isset($orphaned[$feature->id]))
            ->groupBy('pet_id');

        $vectors = $features
            ->filter(fn (PetFeature $feature): bool => $feature->vector !== null)
            ->mapWithKeys(fn (PetFeature $feature): array => [$feature->id => VectorCodec::decode($feature->vector)])
            ->all();

        $scored = $byPet
            ->map(fn (Collection $petFeatures, int $petId): ?array => $this->score($query, $petId, $petFeatures, $vectors))
            ->filter()
            ->sortByDesc(fn (array $row): array => [$row['score'], $row['matched']])
            ->take(self::MAX_RESULTS);

        $pets = Pet::query()
            ->with(['media', 'lostPet.location', 'foundPet.location', 'seenPet.location'])
            ->whereIn('id', $scored->keys()->all())
            ->get()
            ->keyBy('id');

        $results = $scored
            ->filter(fn (array $row, int $petId): bool => $pets->has($petId))
            ->map(fn (array $row, int $petId): array => ['pet' => $pets[$petId], ...$row])
            ->values();

        return ['results' => $results, 'candidates' => count($petIds), 'capped' => $capped];
    }

    /**
     * @return Builder<Pet>
     */
    private function candidates(PetFeatureQuery $query): Builder
    {
        return Pet::query()
            ->where('species', $query->species)
            ->whereHas('identifyingMarks', fn (Builder $features) => $features->searchable())
            ->when($query->excludePetId !== null, fn (Builder $pets) => $pets->whereKeyNot($query->excludePetId))
            ->where(function (Builder $pets) use ($query): void {
                foreach ($query->kinds as $kind) {
                    $pets->orWhereHas($this->relationFor($kind), fn (Builder $post) => $this->gatePost($post, $kind, $query));
                }
            })
            ->orderByDesc('pets.id');
    }

    /**
     * @param  Builder<Model>  $post
     */
    private function gatePost(Builder $post, PetPostKind $kind, PetFeatureQuery $query): void
    {
        if (! $query->includeClosed) {
            $post->where('status', PostStatus::ACTIVE->value);
        }

        if ($query->from !== null) {
            $post->where($kind->dateColumn(), '>=', $query->from->copy()->startOfDay());
        }

        if ($query->until !== null) {
            $post->where($kind->dateColumn(), '<=', $query->until->copy()->endOfDay());
        }

        if ($query->hasArea()) {
            $latDelta = $query->radiusKm / 111.0;
            $lngDelta = $query->radiusKm / max(1.0, 111.0 * cos(deg2rad($query->lat)));

            $post->whereHas('location', fn (Builder $location) => $location
                ->whereBetween('lat', [$query->lat - $latDelta, $query->lat + $latDelta])
                ->whereBetween('lng', [$query->lng - $lngDelta, $query->lng + $lngDelta]));
        }
    }

    private function relationFor(PetPostKind $kind): string
    {
        return match ($kind) {
            PetPostKind::Lost => 'lostPet',
            PetPostKind::Found => 'foundPet',
            PetPostKind::Seen => 'seenPet',
        };
    }

    /**
     * @param  Collection<int, PetFeature>  $petFeatures
     * @param  array<int, array<int, float>>  $vectors
     * @return array{score: float, matched: int, pairs: array<int, array{asked: string, found: PetFeature, similarity: float}>}|null
     */
    private function score(PetFeatureQuery $query, int $petId, Collection $petFeatures, array $vectors): ?array
    {
        $pairs = [];
        $score = 0.0;

        foreach ($query->phrases as $phrase) {
            $best = null;

            foreach ($petFeatures as $feature) {
                $pairing = $this->pair($phrase, $feature, $vectors[$feature->id] ?? null);

                if ($pairing !== null && ($best === null || $pairing['value'] > $best['value'])) {
                    $best = $pairing + ['feature' => $feature];
                }
            }

            if ($best === null) {
                continue;
            }

            $score += $best['value'];
            $pairs[] = ['asked' => $phrase['text'], 'found' => $best['feature'], 'similarity' => round($best['similarity'], 2)];
        }

        if ($pairs === []) {
            return null;
        }

        $score += self::MULTI_MATCH_BONUS * (count($pairs) - 1);

        return ['score' => round($score, 3), 'matched' => count($pairs), 'pairs' => $pairs];
    }

    /**
     * How well one asked phrase matches one stored feature, or null when it
     * does not reach the match bar.
     *
     * @param  array{text: string, region: ?PetFeatureRegion, side: ?PetFeatureSide, vector: ?array<int, float>}  $phrase
     * @param  array<int, float>|null  $vector
     * @return array{value: float, similarity: float}|null
     */
    private function pair(array $phrase, PetFeature $feature, ?array $vector): ?array
    {
        if ($phrase['vector'] !== null && $vector !== null) {
            $similarity = VectorCodec::cosine($phrase['vector'], $vector);

            if ($similarity < self::MATCH_COSINE) {
                return null;
            }

            $value = ($similarity - self::COSINE_FLOOR) / (1 - self::COSINE_FLOOR);
        } else {
            $similarity = $this->wordOverlap($phrase['text'], $feature->text);

            if ($similarity < self::MATCH_WORDS) {
                return null;
            }

            $value = $similarity;
        }

        if ($this->sidesDisagree($phrase['side'], $feature->side)) {
            $value *= self::SIDE_PENALTY;
        }

        if ($phrase['region'] !== null && $phrase['region'] !== $feature->region) {
            $value *= self::REGION_PENALTY;
        }

        return ['value' => $value, 'similarity' => $similarity];
    }

    private function sidesDisagree(?PetFeatureSide $asked, ?PetFeatureSide $found): bool
    {
        return $asked !== null && $found !== null
            && $asked !== PetFeatureSide::Both && $found !== PetFeatureSide::Both
            && $asked !== $found;
    }

    private function wordOverlap(string $a, string $b): float
    {
        $wordsA = $this->significantWords($a);
        $wordsB = $this->significantWords($b);

        if ($wordsA === [] || $wordsB === []) {
            return 0.0;
        }

        return count(array_intersect($wordsA, $wordsB)) / min(count($wordsA), count($wordsB));
    }

    /**
     * @return array<int, string>
     */
    private function significantWords(string $text): array
    {
        return array_values(array_unique(array_filter(
            explode(' ', ExtractPetFeatures::normalizeText($text)),
            fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, self::STOPWORDS, true)
        )));
    }

    /**
     * Free text typed by staff, split into one phrase per seña.
     *
     * @return array<int, string>
     */
    public static function splitPhrases(string $text): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (string $phrase): string => mb_substr(trim(mb_strtolower($phrase)), 0, 160),
            preg_split('/[,;\n\.]+/u', $text) ?: []
        ))));
    }
}
