<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Services\Comparison\TagIdfMap;
use App\Services\Process\PetCompare\PetCompare;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use App\Utils\Enums\TagFacet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Tags\Tag;
use Tests\TestCase;

#[CoversClass(PetCompare::class)]
#[CoversClass(TagIdfMap::class)]
#[CoversClass(TagFacet::class)]
class PetCompareTagsTest extends TestCase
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
        ], $attributes));
    }

    /**
     * @return array{0: Pet, 1: Pet}
     */
    private function makePair(): array
    {
        $petLeft = $this->makePet();
        $petRight = $this->makePet([
            'species' => $petLeft->species,
            'gender' => $petLeft->gender,
        ]);

        return [$petLeft, $petRight];
    }

    private function tag(string $name, TagFacet $facet = TagFacet::Marca): Tag
    {
        return Tag::findOrCreate($name, $facet->value);
    }

    /**
     * @param  array<int, Tag>  $tags
     */
    private function retag(Pet $pet, array $tags): void
    {
        $pet->syncTags($tags);
        $pet->load('tags');

        app(TagIdfMap::class)->flush();
    }

    private function matchPercentage(Pet $petLeft, Pet $petRight): float
    {
        $score = $this->petCompare->getScore($petLeft, $petRight);

        return $this->petCompare->getMatchPercentage($score);
    }

    public function test_tags_weight_is_included_in_max_score(): void
    {
        $weights = (new \ReflectionProperty(PetCompare::class, 'weights'))->getValue($this->petCompare);

        $this->assertArrayHasKey('tags', $weights);
        $this->assertEquals(40, $weights['tags']);
    }

    public function test_shared_tags_raise_the_match_percentage(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $baseline = $this->matchPercentage($petLeft, $petRight);

        $tags = [$this->tag('barbilla-blanca'), $this->tag('cola-en-punta')];
        $this->retag($petLeft, $tags);
        $this->retag($petRight, $tags);

        $this->assertGreaterThan($baseline, $this->matchPercentage($petLeft, $petRight));
    }

    public function test_tagging_only_one_side_never_lowers_the_match_percentage(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $baseline = $this->matchPercentage($petLeft, $petRight);

        $this->retag($petLeft, [$this->tag('barbilla-blanca')]);

        $this->assertEquals($baseline, $this->matchPercentage($petLeft, $petRight));
    }

    public function test_tags_that_do_not_overlap_never_lower_the_match_percentage(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $baseline = $this->matchPercentage($petLeft, $petRight);

        $this->retag($petLeft, [$this->tag('barbilla-blanca')]);
        $this->retag($petRight, [$this->tag('oreja-partida')]);

        $this->assertEquals($baseline, $this->matchPercentage($petLeft, $petRight));
    }

    public function test_a_partial_overlap_scores_below_a_full_one(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $blanca = $this->tag('barbilla-blanca');
        $punta = $this->tag('cola-en-punta');
        $oreja = $this->tag('oreja-partida');

        $this->retag($petLeft, [$blanca, $punta]);
        $this->retag($petRight, [$blanca, $punta]);
        $fullOverlap = $this->matchPercentage($petLeft, $petRight);

        $this->retag($petLeft, [$blanca, $punta]);
        $this->retag($petRight, [$blanca, $oreja]);
        $partialOverlap = $this->matchPercentage($petLeft, $petRight);

        $this->assertGreaterThan($partialOverlap, $fullOverlap);
    }

    public function test_a_facet_only_one_side_describes_is_ignored(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $blanca = $this->tag('barbilla-blanca');

        $this->retag($petLeft, [$blanca]);
        $this->retag($petRight, [$blanca]);
        $markOnly = $this->matchPercentage($petLeft, $petRight);

        $this->retag($petLeft, [$blanca, $this->tag('miedosa', TagFacet::Conducta)]);
        $this->retag($petRight, [$blanca]);

        $this->assertEquals($markOnly, $this->matchPercentage($petLeft, $petRight));
    }

    public function test_a_behaviour_match_is_worth_less_than_a_mark_match(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $mark = $this->tag('barbilla-blanca');
        $this->retag($petLeft, [$mark]);
        $this->retag($petRight, [$mark]);
        $markMatch = $this->matchPercentage($petLeft, $petRight);

        $behaviour = $this->tag('miedosa', TagFacet::Conducta);
        $this->retag($petLeft, [$behaviour]);
        $this->retag($petRight, [$behaviour]);
        $behaviourMatch = $this->matchPercentage($petLeft, $petRight);

        $this->assertGreaterThan($behaviourMatch, $markMatch);
    }

    public function test_a_rare_tag_is_stronger_evidence_than_a_common_one(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $common = $this->tag('atigrado');
        $rare = $this->tag('barbilla-blanca');

        // Spread the common tag across the catalogue so it stops discriminating.
        Pet::factory()->count(15)->create()->each(fn (Pet $pet) => $pet->syncTags([$common]));

        $this->retag($petLeft, [$rare]);
        $this->retag($petRight, [$rare]);
        $rareMatch = $this->matchPercentage($petLeft, $petRight);

        $this->retag($petLeft, [$common]);
        $this->retag($petRight, [$common]);
        $commonMatch = $this->matchPercentage($petLeft, $petRight);

        $this->assertGreaterThan($commonMatch, $rareMatch);
    }

    public function test_untyped_legacy_tags_are_read_as_marks(): void
    {
        [$petLeft, $petRight] = $this->makePair();

        $legacy = Tag::findOrCreate('barbilla-blanca');
        $this->assertNull($legacy->type);

        $this->retag($petLeft, [$legacy]);
        $this->retag($petRight, [$legacy, $this->tag('miedosa', TagFacet::Conducta)]);

        $legacyMatch = $this->matchPercentage($petLeft, $petRight);

        $typed = $this->tag('oreja-partida');
        $this->retag($petLeft, [$typed]);
        $this->retag($petRight, [$typed, $this->tag('miedosa', TagFacet::Conducta)]);

        $this->assertEquals($this->matchPercentage($petLeft, $petRight), $legacyMatch);
    }
}
