<?php

namespace App\Services\Process\PetCompare;

use App\Models\Pet;
use App\Services\Comparison\TagIdfMap;
use App\Services\Process\Color\ColorCompare;
use App\Utils\Enums\Gender;
use App\Utils\Enums\TagFacet;
use Spatie\Tags\Tag;

class PetCompare
{
    private const VERSION = 14;

    private const COLOR_DISTANCE_THRESHOLD = 25;

    private const POSITION_EMPHASIS = 0.45;

    private const POSITION_WEIGHTS = [0.50, 0.30, 0.20];

    /**
     * How fast shared tags stop adding to the score. One shared rare tag lands
     * around 0.76 of its facet, two around 0.94.
     */
    private const TAG_SATURATION = 1.6;

    /**
     * Criteria that may only lift a pair, never drag it down: they add to the
     * applicable weight only as much as they actually scored. Tags belong here
     * because a tag missing from a post means nobody wrote it down, not that
     * the pet lacks the trait.
     */
    private const EARNED_WEIGHT_KEYS = ['tags'];

    protected array $weights = [
        'breed_id' => 120,
        'size' => 100,
        'coat_colors' => 90,
        'distance_bonus' => 50,
        'tags' => 40,
        'collar_color' => 30,
        'tail_length' => 25,
        'collar' => 20,
        'idtag' => 20,
        'coat_length' => 15,
        'neutered' => 10,
        'eyes_color' => 10,
        'age' => 5,
    ];

    protected float $applicableWeight = 0;

    /**
     * Criteria left out of the score entirely, see {@see self::skipping()}.
     *
     * @var list<string>
     */
    private array $skipped = [];

    /**
     * What each criterion scored in the last {@see self::getScore()}, null where it
     * did not apply.
     *
     * @var array<string, float|null>
     */
    private array $criteria = [];

    public function __construct(
        private ColorCompare $colorCompare,
        private TagIdfMap $tagIdfMap,
    ) {
        // ...
    }

    /**
     * A copy that leaves these criteria out of the score. For a pet described
     * from outside (an agent, a partner) a trait it never stated is unknown,
     * not a mismatch against the one our post has.
     *
     * @param  list<string>  $criteria  keys of {@see self::$weights}
     */
    public function skipping(array $criteria): static
    {
        $copy = clone $this;
        $copy->skipped = $criteria;

        return $copy;
    }

    public function getScore(Pet $petLeft, Pet $petRight, ?float $distance = null, ?float $radius = null): float
    {
        $this->criteria = [];

        // Check mandatory match for species
        if ($petLeft->species !== $petRight->species) {
            $this->applicableWeight = array_sum($this->weights);

            return 0;
        }

        // Gender: M vs F = hard filter, either UNDETERMINED = soft penalty
        $genderMultiplier = 1.0;
        $leftGender = $petLeft->gender;
        $rightGender = $petRight->gender;

        if ($leftGender !== $rightGender) {
            if ($leftGender === Gender::UNDETERMINED->value || $rightGender === Gender::UNDETERMINED->value) {
                $genderMultiplier = 0.85;
            } else {
                $this->applicableWeight = array_sum($this->weights);

                return 0;
            }
        }

        $comparisons = [
            'breed_id' => $this->compareBreed($petLeft->breed_id, $petRight->breed_id),
            'size' => $this->compareSize($petLeft->size, $petRight->size),
            'age' => $this->compareAge($petLeft->age(), $petRight->age()),
            'coat_colors' => $this->compareColors($petLeft, $petRight),
            'eyes_color' => $this->compareColor($petLeft->eyes_color, $petRight->eyes_color),
            'coat_length' => $this->compareNumerical($petLeft->coat_length, $petRight->coat_length),
            'tail_length' => $this->compareTailLength($petLeft->tail_length, $petRight->tail_length),
            'neutered' => $this->compareNeutered($petLeft->is_neutered, $petRight->is_neutered),
            'collar' => $this->compareCollar($petLeft->collar, $petRight->collar),
            'collar_color' => $this->compareColor($petLeft->collar_color, $petRight->collar_color),
            'idtag' => $this->compareIdTag($petLeft->idtag, $petRight->idtag),
            'tags' => $this->compareTags($petLeft, $petRight),
            'distance_bonus' => $this->compareDistance($distance, $radius),
        ];

        $score = 0;
        $applicableWeight = 0;

        foreach ($comparisons as $key => $result) {
            if ($result === null || in_array($key, $this->skipped, true)) {
                $this->criteria[$key] = null;

                continue;
            }

            $this->criteria[$key] = $result;

            $contribution = $result * $this->weights[$key];

            $score += $contribution;
            $applicableWeight += in_array($key, self::EARNED_WEIGHT_KEYS, true)
                ? $contribution
                : $this->weights[$key];
        }

        $this->applicableWeight = $applicableWeight > 0 ? $applicableWeight : 1;

        return $score * $genderMultiplier;
    }

    public function getMatchPercentage(float $score, ?float $applicableWeight = null): float
    {
        $weight = $applicableWeight ?? $this->applicableWeight;

        if ($weight <= 0) {
            return 0;
        }

        return intval($score / $weight * 100);
    }

    public function getMaxScore(): int
    {
        return array_sum($this->weights);
    }

    public function getApplicableWeight(): float
    {
        return $this->applicableWeight;
    }

    protected function compareBreed(?int $breedId1, ?int $breedId2): ?float
    {
        if (is_null($breedId1) && is_null($breedId2)) {
            return null;
        }

        if (is_null($breedId1) || is_null($breedId2)) {
            return 0.0;
        }

        return $breedId1 === $breedId2 ? 1.0 : 0.0;
    }

    protected function compareSize(?int $size1, ?int $size2): ?float
    {
        if (is_null($size1) && is_null($size2)) {
            return null;
        }

        if (is_null($size1) || is_null($size2)) {
            return 0.0;
        }

        $sizeDiff = abs($size1 - $size2);

        return $this->normalizeDifference($sizeDiff, 2);
    }

    protected function compareAge(?int $age1, ?int $age2): ?float
    {
        if (is_null($age1) && is_null($age2)) {
            return null;
        }

        if (is_null($age1) || is_null($age2)) {
            return 0.0;
        }

        $ageDiff = abs($age1 - $age2);

        return $this->normalizeDifference($ageDiff, 6);
    }

    protected function compareColors(Pet $petLeft, Pet $petRight): ?float
    {
        $colorsLeft = [
            $petLeft->coat_color_1,
            $petLeft->coat_color_2,
            $petLeft->coat_color_3,
        ];
        $colorsRight = [
            $petRight->coat_color_1,
            $petRight->coat_color_2,
            $petRight->coat_color_3,
        ];

        $filledLeft = array_values(array_filter($colorsLeft));
        $filledRight = array_values(array_filter($colorsRight));

        if (empty($filledLeft) && empty($filledRight)) {
            return null;
        }

        if (empty($filledLeft) || empty($filledRight)) {
            return 0.0;
        }

        $positionScore = $this->computePositionScore($colorsLeft, $colorsRight);
        $greedyScore = $this->computeGreedyScore($filledLeft, $filledRight);

        $blended = ($positionScore * self::POSITION_EMPHASIS)
            + ($greedyScore * (1 - self::POSITION_EMPHASIS));

        return min($blended, 1.0);
    }

    /**
     * Compare colors at the same positions, weighted by position importance.
     * Primary color match is most valuable, secondary next, tertiary least.
     */
    private function computePositionScore(array $colorsLeft, array $colorsRight): float
    {
        $score = 0.0;
        $totalWeight = 0.0;

        for ($i = 0; $i < 3; $i++) {
            if ($colorsLeft[$i] !== null && $colorsRight[$i] !== null) {
                $similarity = $this->normalizeColorDifference(
                    $this->colorCompare->colorDistance($colorsLeft[$i], $colorsRight[$i])
                );
                $score += $similarity * self::POSITION_WEIGHTS[$i];
                $totalWeight += self::POSITION_WEIGHTS[$i];
            }
        }

        return $totalWeight > 0 ? $score / $totalWeight : 0.0;
    }

    /**
     * Position-agnostic greedy best-match pairing.
     * Finds the optimal color pairing regardless of position order.
     */
    private function computeGreedyScore(array $colorsLeft, array $colorsRight): float
    {
        $maxCount = max(count($colorsLeft), count($colorsRight));

        $pairs = [];
        foreach ($colorsLeft as $i => $colorL) {
            foreach ($colorsRight as $j => $colorR) {
                $distance = $this->colorCompare->colorDistance($colorL, $colorR);
                $pairs[] = [
                    'i' => $i,
                    'j' => $j,
                    'similarity' => $this->normalizeColorDifference($distance),
                ];
            }
        }

        usort($pairs, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);

        $usedLeft = [];
        $usedRight = [];
        $totalSimilarity = 0.0;

        foreach ($pairs as $pair) {
            if (in_array($pair['i'], $usedLeft) || in_array($pair['j'], $usedRight)) {
                continue;
            }
            $totalSimilarity += $pair['similarity'];
            $usedLeft[] = $pair['i'];
            $usedRight[] = $pair['j'];
        }

        return min($totalSimilarity / $maxCount, 1.0);
    }

    protected function compareColor(?string $color1, ?string $color2): ?float
    {
        if (is_null($color1) && is_null($color2)) {
            return null;
        }

        if (is_null($color1) || is_null($color2)) {
            return 0.0;
        }

        $colorDiff = $this->colorCompare->colorDistance($color1, $color2);

        return $this->normalizeColorDifference($colorDiff);
    }

    protected function compareTailLength(?int $value1, ?int $value2): ?float
    {
        if (is_null($value1) && is_null($value2)) {
            return null;
        }

        if (is_null($value1) || is_null($value2)) {
            return 0.0;
        }

        return $this->normalizeDifference(abs($value1 - $value2), 2);
    }

    protected function compareNeutered($neutered1, $neutered2): ?float
    {
        if (is_null($neutered1) && is_null($neutered2)) {
            return null;
        }

        $n1 = $this->normalizeYNU($neutered1);
        $n2 = $this->normalizeYNU($neutered2);

        if ($n1 === $n2) {
            return 1.0;
        }

        if ($n1 === 'U' || $n2 === 'U') {
            return 0.5;
        }

        return 0.0;
    }

    protected function compareCollar(?string $collar1, ?string $collar2): ?float
    {
        if (is_null($collar1) && is_null($collar2)) {
            return null;
        }

        if ($collar1 === $collar2) {
            return 1.0;
        }

        if ($collar1 === 'U' || $collar2 === 'U') {
            return 0.5;
        }

        return 0.0;
    }

    protected function compareIdTag($idtag1, $idtag2): ?float
    {
        if (is_null($idtag1) && is_null($idtag2)) {
            return null;
        }

        if (is_null($idtag1) || is_null($idtag2)) {
            return 0.5;
        }

        if ($idtag1 === $idtag2) {
            return $idtag1 === 'Y' ? 1.0 : 0.5;
        }

        if ($idtag1 === 'U' || $idtag2 === 'U') {
            return 0.5;
        }

        // Y vs N
        return 0.0;
    }

    protected function compareDistance(?float $distance, ?float $radius): ?float
    {
        if (is_null($distance) || is_null($radius) || $radius <= 0) {
            return null;
        }

        if ($distance <= 0) {
            return 1.0;
        }

        if ($distance >= $radius) {
            return 0.0;
        }

        return 1.0 - ($distance / $radius);
    }

    /**
     * Score the tags the two posts have in common.
     *
     * Only shared tags count. A tag on one post and not the other is a gap in
     * what somebody wrote down rather than a difference between the animals, so
     * it is passed over instead of held against the pair. Each facet then
     * accumulates independently: its own matches saturate towards the ceiling
     * the facet is worth, weighted by how rare each shared tag is, and the
     * facets combine as separate pieces of evidence pointing the same way.
     */
    protected function compareTags(Pet $petLeft, Pet $petRight): ?float
    {
        $sharedByFacet = $this->sharedTagsByFacet($petLeft, $petRight);

        if ($sharedByFacet === []) {
            return null;
        }

        $unexplained = 1.0;

        foreach ($sharedByFacet as $facetValue => $tagIds) {
            $evidence = 0.0;

            foreach ($tagIds as $tagId) {
                $evidence += $this->tagIdfMap->for($tagId);
            }

            $unexplained *= 1.0 - TagFacet::from($facetValue)->weight()
                * (1.0 - exp(-self::TAG_SATURATION * $evidence));
        }

        return 1.0 - $unexplained;
    }

    /**
     * The ids of the tags both pets carry, grouped by facet.
     *
     * @return array<string, array<int, int>>
     */
    private function sharedTagsByFacet(Pet $petLeft, Pet $petRight): array
    {
        $rightIds = [];

        /** @var Tag $tag */
        foreach ($petRight->tags as $tag) {
            $rightIds[$tag->id] = true;
        }

        $shared = [];

        /** @var Tag $tag */
        foreach ($petLeft->tags as $tag) {
            if (! isset($rightIds[$tag->id])) {
                continue;
            }

            $shared[TagFacet::fromType($tag->type)->value][] = (int) $tag->id;
        }

        return $shared;
    }

    protected function compareNumerical(?float $value1, ?float $value2): ?float
    {
        if (is_null($value1) && is_null($value2)) {
            return null;
        }

        if (is_null($value1) || is_null($value2) || ($value1 == 0 && $value2 == 0)) {
            return 0.0;
        }

        $maxValue = max($value1, $value2);
        if ($maxValue == 0) {
            return 0.0;
        }

        return 1.0 - (abs($value1 - $value2) / $maxValue);
    }

    protected function normalizeDifference(float $difference, float $threshold): float
    {
        return $difference <= $threshold ? 1.0 - ($difference / $threshold) : 0.0;
    }

    protected function normalizeColorDifference(?float $colorDiff): float
    {
        if (is_null($colorDiff)) {
            return 0.0;
        }

        return $colorDiff <= self::COLOR_DISTANCE_THRESHOLD
            ? 1.0 - ($colorDiff / self::COLOR_DISTANCE_THRESHOLD)
            : 0.0;
    }

    /**
     * Normalize boolean-like neutered values (true/false/1/0/Y/N/U) to Y/N/U string.
     */
    private function normalizeYNU($value): string
    {
        if ($value === true || $value === 1 || $value === '1' || $value === 'Y') {
            return 'Y';
        }

        if ($value === false || $value === 0 || $value === '0' || $value === 'N') {
            return 'N';
        }

        return 'U';
    }

    public function getVersion(): int
    {
        return self::VERSION;
    }

    /**
     * The engine's name in MEIDAM-AR Intercambio: search results carry it, and the
     * comparison annex of the protocol describes exactly this version.
     */
    public function engine(): string
    {
        return 'misionmascota-petcompare/'.self::VERSION;
    }

    /**
     * What each criterion scored in the last {@see self::getScore()}, from 0 to 1,
     * or null where it did not apply. Empty when species or sex ruled the pair
     * out before any criterion ran.
     *
     * @return array<string, float|null>
     */
    public function getCriteria(): array
    {
        return $this->criteria;
    }
}
