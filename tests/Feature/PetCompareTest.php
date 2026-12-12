<?php

namespace Tests\Feature;

use App\Models\Breed;
use App\Models\Pet;
use App\Services\Process\Color\ColorCompare;
use App\Services\Process\PetCompare\PetCompare;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetCompare::class)]
#[CoversClass(ColorCompare::class)]
class PetCompareTest extends TestCase
{
    use RefreshDatabase;

    private PetCompare $petCompare;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petCompare = app(PetCompare::class);
    }

    private function makePet(array $attributes = []): Pet
    {
        return Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'breed_id' => null,
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
            'eyes_color' => null,
            'collar_color' => null,
            'collar' => null,
            'idtag' => null,
            'is_neutered' => null,
            'tail_length' => null,
            'coat_length' => null,
            'size' => null,
            'date_of_birth' => null,
        ], $attributes));
    }

    // --- Version ---

    public function test_version_is_14(): void
    {
        $this->assertEquals(14, $this->petCompare->getVersion());
    }

    // --- Phase 1: Fix 1 - idtag scoring ---

    public function test_idtag_both_yes_scores_full(): void
    {
        $pet1 = $this->makePet(['idtag' => 'Y']);
        $pet2 = $this->makePet(['idtag' => 'Y']);

        $scoreWith = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['idtag' => 'N']);
        $pet4 = $this->makePet(['idtag' => 'N']);

        $scoreWithout = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreWithout, $scoreWith);
    }

    public function test_idtag_yes_vs_no_scores_zero(): void
    {
        $pet1 = $this->makePet(['idtag' => 'Y']);
        $pet2 = $this->makePet(['idtag' => 'N']);

        $score = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['idtag' => 'Y']);
        $pet4 = $this->makePet(['idtag' => 'Y']);

        $scoreMatch = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($score, $scoreMatch);
    }

    public function test_idtag_undetermined_scores_half(): void
    {
        $pet1 = $this->makePet(['idtag' => 'Y']);
        $pet2 = $this->makePet(['idtag' => 'U']);

        $scoreUndetermined = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['idtag' => 'Y']);
        $pet4 = $this->makePet(['idtag' => 'N']);

        $scoreMismatch = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreMismatch, $scoreUndetermined);
    }

    // --- Phase 1: Fix 2 - collar/neutered undetermined ---

    public function test_collar_undetermined_vs_yes_scores_half(): void
    {
        $pet1 = $this->makePet(['collar' => 'Y']);
        $pet2 = $this->makePet(['collar' => 'U']);

        $scoreU = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['collar' => 'Y']);
        $pet4 = $this->makePet(['collar' => 'N']);

        $scoreN = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreN, $scoreU);
    }

    public function test_collar_yes_vs_yes_scores_full(): void
    {
        $pet1 = $this->makePet(['collar' => 'Y']);
        $pet2 = $this->makePet(['collar' => 'Y']);

        $scoreMatch = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['collar' => 'Y']);
        $pet4 = $this->makePet(['collar' => 'U']);

        $scoreU = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreU, $scoreMatch);
    }

    public function test_neutered_undetermined_vs_yes_scores_half(): void
    {
        $pet1 = $this->makePet(['is_neutered' => 'Y']);
        $pet2 = $this->makePet(['is_neutered' => 'U']);

        $scoreU = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['is_neutered' => 'Y']);
        $pet4 = $this->makePet(['is_neutered' => 'N']);

        $scoreN = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreN, $scoreU);
    }

    public function test_neutered_both_yes_scores_full(): void
    {
        $pet1 = $this->makePet(['is_neutered' => 'Y']);
        $pet2 = $this->makePet(['is_neutered' => 'Y']);

        $scoreMatch = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['is_neutered' => 'Y']);
        $pet4 = $this->makePet(['is_neutered' => 'U']);

        $scoreU = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreU, $scoreMatch);
    }

    // --- Phase 1: Fix 3 - tail_length normalized ---

    public function test_tail_length_close_values_score_higher_than_distant(): void
    {
        $pet1 = $this->makePet(['tail_length' => 3]);
        $pet2 = $this->makePet(['tail_length' => 4]);

        $scoreClose = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['tail_length' => 1]);
        $pet4 = $this->makePet(['tail_length' => 5]);

        $scoreFar = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreFar, $scoreClose);
    }

    public function test_tail_length_same_scores_full(): void
    {
        $pet1 = $this->makePet(['tail_length' => 3]);
        $pet2 = $this->makePet(['tail_length' => 3]);

        $scoreMatch = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['tail_length' => 3]);
        $pet4 = $this->makePet(['tail_length' => 4]);

        $scoreClose = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreClose, $scoreMatch);
    }

    // --- Phase 1: Fix 4 - color score capped ---

    public function test_color_comparison_does_not_exceed_one(): void
    {
        $pet1 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#00FF00',
        ]);
        $pet2 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#00FF00',
        ]);

        $score = $this->petCompare->getScore($pet1, $pet2);
        $percentage = $this->petCompare->getMatchPercentage($score);

        $this->assertLessThanOrEqual(100, $percentage);
    }

    // --- Phase 2: Fix 5 - null-tolerant scoring ---

    public function test_null_breed_on_both_does_not_penalize(): void
    {
        $pet1 = $this->makePet([
            'breed_id' => null,
            'size' => 3,
            'coat_color_1' => '#FF0000',
        ]);
        $pet2 = $this->makePet([
            'breed_id' => null,
            'size' => 3,
            'coat_color_1' => '#FF0000',
        ]);

        $score = $this->petCompare->getScore($pet1, $pet2);
        $percentage = $this->petCompare->getMatchPercentage($score);

        // Without null-tolerant scoring, this would be capped at ~75%
        // With null-tolerant, breed is excluded from denominator
        $this->assertGreaterThan(75, $percentage);
    }

    public function test_all_nulls_does_not_divide_by_zero(): void
    {
        $pet1 = $this->makePet();
        $pet2 = $this->makePet();

        $score = $this->petCompare->getScore($pet1, $pet2);
        $percentage = $this->petCompare->getMatchPercentage($score);

        $this->assertGreaterThanOrEqual(0, $percentage);
        $this->assertLessThanOrEqual(100, $percentage);
    }

    public function test_applicable_weight_excludes_null_attributes(): void
    {
        $pet1 = $this->makePet(['breed_id' => null, 'size' => null]);
        $pet2 = $this->makePet(['breed_id' => null, 'size' => null]);

        $this->petCompare->getScore($pet1, $pet2);
        $applicableWeight = $this->petCompare->getApplicableWeight();

        $totalWeight = $this->petCompare->getMaxScore();

        // breed_id (120) and size (100) should be excluded
        $this->assertLessThan($totalWeight, $applicableWeight);
    }

    // --- Phase 2: Fix 6 - UNDETERMINED gender soft filter ---

    public function test_undetermined_gender_does_not_hard_filter(): void
    {
        $pet1 = $this->makePet([
            'gender' => Gender::MALE->value,
            'size' => 3,
        ]);
        $pet2 = $this->makePet([
            'gender' => Gender::UNDETERMINED->value,
            'size' => 3,
        ]);

        $score = $this->petCompare->getScore($pet1, $pet2);

        $this->assertGreaterThan(0, $score);
    }

    public function test_undetermined_gender_applies_penalty(): void
    {
        $pet1 = $this->makePet([
            'gender' => Gender::MALE->value,
            'size' => 3,
        ]);
        $pet2 = $this->makePet([
            'gender' => Gender::MALE->value,
            'size' => 3,
        ]);

        $scoreMatch = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet([
            'gender' => Gender::MALE->value,
            'size' => 3,
        ]);
        $pet4 = $this->makePet([
            'gender' => Gender::UNDETERMINED->value,
            'size' => 3,
        ]);

        $scoreUndetermined = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreUndetermined, $scoreMatch);
    }

    public function test_male_vs_female_still_returns_zero(): void
    {
        $pet1 = $this->makePet(['gender' => Gender::MALE->value]);
        $pet2 = $this->makePet(['gender' => Gender::FEMALE->value]);

        $score = $this->petCompare->getScore($pet1, $pet2);

        $this->assertEquals(0, $score);
    }

    // --- Phase 2: Fix 7 - relaxed size comparison ---

    public function test_size_diff_of_one_scores_half(): void
    {
        $pet1 = $this->makePet(['size' => 3]);
        $pet2 = $this->makePet(['size' => 4]);

        $scoreClose = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['size' => 3]);
        $pet4 = $this->makePet(['size' => 3]);

        $scoreSame = $this->petCompare->getScore($pet3, $pet4);

        // Size diff of 1 should score 0.5 with threshold 2
        $this->assertGreaterThan($scoreClose, $scoreSame);
        $this->assertGreaterThan(0, $scoreClose);
    }

    public function test_size_diff_of_two_scores_zero(): void
    {
        $pet1 = $this->makePet(['size' => 1]);
        $pet2 = $this->makePet(['size' => 3]);

        $scoreFar = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet(['size' => 3]);
        $pet4 = $this->makePet(['size' => 4]);

        $scoreClose = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreFar, $scoreClose);
    }

    // --- Phase 3: Fix 8 - position-aware color pairing ---

    public function test_aligned_colors_score_higher_than_swapped(): void
    {
        $pet1 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#0000FF',
        ]);
        $pet2 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#0000FF',
        ]);

        $scoreAligned = $this->petCompare->getScore($pet1, $pet2);

        $pet3 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#0000FF',
        ]);
        $pet4 = $this->makePet([
            'coat_color_1' => '#0000FF',
            'coat_color_2' => '#FF0000',
        ]);

        $scoreSwapped = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreSwapped, $scoreAligned);
    }

    public function test_swapped_colors_still_score_positively(): void
    {
        $pet1 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#0000FF',
        ]);
        $pet2 = $this->makePet([
            'coat_color_1' => '#0000FF',
            'coat_color_2' => '#FF0000',
        ]);

        $score = $this->petCompare->getScore($pet1, $pet2);

        $this->assertGreaterThan(0, $score);
    }

    public function test_swapped_similar_colors_score_higher_than_swapped_distinct(): void
    {
        // Two similar browns swapped - should score well since they're perceptually close
        $pet1 = $this->makePet([
            'coat_color_1' => '#8B4513',
            'coat_color_2' => '#A0522D',
        ]);
        $pet2 = $this->makePet([
            'coat_color_1' => '#A0522D',
            'coat_color_2' => '#8B4513',
        ]);

        $scoreSimilarSwap = $this->petCompare->getScore($pet1, $pet2);

        // Red vs Blue swapped - should score lower due to position mismatch
        $pet3 = $this->makePet([
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#0000FF',
        ]);
        $pet4 = $this->makePet([
            'coat_color_1' => '#0000FF',
            'coat_color_2' => '#FF0000',
        ]);

        $scoreDistinctSwap = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThan($scoreDistinctSwap, $scoreSimilarSwap);
    }

    public function test_third_color_match_adds_value(): void
    {
        // Both have 2 matching colors
        $pet1 = $this->makePet([
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
        ]);
        $pet2 = $this->makePet([
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
        ]);

        $scoreWithout = $this->petCompare->getScore($pet1, $pet2);

        // Both have 3 matching colors
        $pet3 = $this->makePet([
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#8B4513',
        ]);
        $pet4 = $this->makePet([
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#8B4513',
        ]);

        $scoreWith = $this->petCompare->getScore($pet3, $pet4);

        $this->assertGreaterThanOrEqual($scoreWithout, $scoreWith);
    }

    // --- Phase 3: Fix 9 - CIE76 Delta E color distance ---

    public function test_cie76_similar_colors_score_high(): void
    {
        $colorCompare = new ColorCompare;

        // Two very similar browns
        $distance = $colorCompare->colorDistance('#8B4513', '#A0522D');

        $this->assertNotNull($distance);
        $this->assertLessThan(25, $distance);
    }

    public function test_cie76_different_colors_score_high_distance(): void
    {
        $colorCompare = new ColorCompare;

        // Red vs Blue - very different
        $distance = $colorCompare->colorDistance('#FF0000', '#0000FF');

        $this->assertNotNull($distance);
        $this->assertGreaterThan(25, $distance);
    }

    public function test_cie76_null_colors_return_null(): void
    {
        $colorCompare = new ColorCompare;

        $distance = $colorCompare->colorDistance(null, '#FF0000');
        $this->assertNull($distance);

        $distance = $colorCompare->colorDistance('#FF0000', null);
        $this->assertNull($distance);
    }

    // --- Phase 3: Fix 10 - distance bonus ---

    public function test_close_distance_scores_higher_than_far(): void
    {
        $pet1 = $this->makePet(['size' => 3]);
        $pet2 = $this->makePet(['size' => 3]);

        $scoreClose = $this->petCompare->getScore($pet1, $pet2, distance: 5, radius: 60);
        $scoreFar = $this->petCompare->getScore($pet1, $pet2, distance: 50, radius: 60);

        $this->assertGreaterThan($scoreFar, $scoreClose);
    }

    public function test_zero_distance_scores_max_bonus(): void
    {
        $pet1 = $this->makePet(['size' => 3]);
        $pet2 = $this->makePet(['size' => 3]);

        $scoreZero = $this->petCompare->getScore($pet1, $pet2, distance: 0, radius: 60);
        $scoreHalf = $this->petCompare->getScore($pet1, $pet2, distance: 30, radius: 60);

        $this->assertGreaterThan($scoreHalf, $scoreZero);
    }

    public function test_no_distance_excludes_bonus_from_denominator(): void
    {
        $pet1 = $this->makePet(['size' => 3]);
        $pet2 = $this->makePet(['size' => 3]);

        $this->petCompare->getScore($pet1, $pet2);
        $weightWithout = $this->petCompare->getApplicableWeight();

        $this->petCompare->getScore($pet1, $pet2, distance: 10, radius: 60);
        $weightWith = $this->petCompare->getApplicableWeight();

        // distance_bonus weight (50) should be included when distance is provided
        $this->assertGreaterThan($weightWithout, $weightWith);
    }

    // --- Species hard filter still works ---

    public function test_different_species_returns_zero(): void
    {
        $pet1 = $this->makePet(['species' => Species::DOG->value]);
        $pet2 = $this->makePet(['species' => Species::CAT->value]);

        $score = $this->petCompare->getScore($pet1, $pet2);

        $this->assertEquals(0, $score);
    }

    // --- Integration: achievable score ---

    public function test_identical_pets_can_reach_100_percent(): void
    {
        $breed = Breed::create(['species' => Species::DOG->value, 'name' => 'Labrador', 'enabled' => true]);

        $pet1 = $this->makePet([
            'breed_id' => $breed->id,
            'size' => 3,
            'coat_color_1' => '#8B4513',
            'coat_length' => 2,
            'tail_length' => 3,
            'is_neutered' => 'Y',
            'collar' => 'Y',
            'collar_color' => '#000000',
            'idtag' => 'Y',
            'eyes_color' => '#654321',
        ]);
        $pet2 = $this->makePet([
            'breed_id' => $breed->id,
            'size' => 3,
            'coat_color_1' => '#8B4513',
            'coat_length' => 2,
            'tail_length' => 3,
            'is_neutered' => 'Y',
            'collar' => 'Y',
            'collar_color' => '#000000',
            'idtag' => 'Y',
            'eyes_color' => '#654321',
        ]);

        $score = $this->petCompare->getScore($pet1, $pet2, distance: 0, radius: 60);
        $percentage = $this->petCompare->getMatchPercentage($score);

        $this->assertEquals(100, $percentage);
    }
}
