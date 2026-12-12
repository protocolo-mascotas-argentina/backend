<?php

namespace Tests\Feature;

use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Models\SeenPet;
use App\Services\PetFeatures\PetFeatureQuery;
use App\Services\PetFeatures\PetFeatureSearch;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Settings\PetFeatureSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetFeatureSearch::class)]
class PetFeatureSearchTest extends TestCase
{
    use DatabaseTransactions;

    private const EAR = [1, 0, 0, 0];

    private const TAIL = [0, 1, 0, 0];

    private const CHEST = [0, 0, 1, 0];

    protected function setUp(): void
    {
        parent::setUp();

        PetFeatureSettings::fake([
            'enabled' => true,
            'minConfidence' => 7,
            'maxFeatures' => 8,
            'maxPhotos' => 4,
            'candidateCap' => 3000,
        ]);
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $postClass
     * @param  array<string, mixed>  $post
     */
    private function caseWith(string $postClass = FoundPet::class, string $species = 'D', array $post = []): Pet
    {
        $pet = Pet::factory()->create(['species' => $species]);

        $postClass::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            ...$post,
        ]);

        return $pet;
    }

    /**
     * @param  array<int, array{0: string, 1: array<int, int>, 2?: ?PetFeatureSide}>  $phrases
     * @param  array<string, mixed>  $overrides
     */
    private function featureQuery(array $phrases, array $overrides = []): PetFeatureQuery
    {
        return new PetFeatureQuery(...[
            'phrases' => array_map(fn (array $phrase): array => [
                'text' => $phrase[0],
                'region' => null,
                'side' => $phrase[2] ?? null,
                'vector' => VectorCodec::normalize($phrase[1]),
            ], $phrases),
            'species' => Species::DOG->value,
            'kinds' => [PetPostKind::Found, PetPostKind::Seen],
            ...$overrides,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function rankedIds(PetFeatureQuery $query): array
    {
        return app(PetFeatureSearch::class)->search($query)['results']->pluck('pet.id')->all();
    }

    public function test_cases_sharing_more_señas_rank_first(): void
    {
        $one = $this->caseWith();
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $one->id, 'text' => 'oreja con muesca']);

        $two = $this->caseWith();
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $two->id, 'text' => 'oreja con una muesca']);
        PetFeature::factory()->embedded(self::TAIL)->create(['pet_id' => $two->id, 'text' => 'punta de la cola blanca', 'region' => PetFeatureRegion::Tail]);

        $none = $this->caseWith();
        PetFeature::factory()->embedded(self::CHEST)->create(['pet_id' => $none->id, 'text' => 'mancha en el pecho']);

        $outcome = app(PetFeatureSearch::class)->search($this->featureQuery([
            ['muesca en la oreja', self::EAR],
            ['cola con punta blanca', self::TAIL],
        ]));

        $this->assertSame([$two->id, $one->id], $outcome['results']->pluck('pet.id')->all());
        $this->assertSame(2, $outcome['results']->first()['matched']);
        $this->assertSame('muesca en la oreja', $outcome['results']->first()['pairs'][0]['asked']);
    }

    public function test_it_only_looks_at_the_same_species_and_the_asked_kinds(): void
    {
        $cat = $this->caseWith(FoundPet::class, Species::CAT->value);
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $cat->id]);

        $lost = $this->caseWith(LostPet::class);
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $lost->id]);

        $seen = $this->caseWith(SeenPet::class);
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $seen->id]);

        $this->assertSame([$seen->id], $this->rankedIds($this->featureQuery([['oreja', self::EAR]])));
    }

    public function test_closed_cases_only_show_when_asked(): void
    {
        $reunited = $this->caseWith(FoundPet::class, post: ['status' => PostStatus::REUNITED->value]);
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $reunited->id]);

        $this->assertSame([], $this->rankedIds($this->featureQuery([['oreja', self::EAR]])));
        $this->assertSame([$reunited->id], $this->rankedIds($this->featureQuery([['oreja', self::EAR]], ['includeClosed' => true])));
    }

    public function test_the_area_gate_keeps_far_cases_out(): void
    {
        $near = $this->caseWith(FoundPet::class, post: ['location_id' => Location::factory()->create(['lat' => -34.60, 'lng' => -58.40])->id]);
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $near->id]);

        $far = $this->caseWith(FoundPet::class, post: ['location_id' => Location::factory()->create(['lat' => -31.40, 'lng' => -64.18])->id]);
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $far->id]);

        $this->assertSame([$near->id], $this->rankedIds($this->featureQuery([['oreja', self::EAR]], ['lat' => -34.61, 'lng' => -58.41, 'radiusKm' => 10.0])));
    }

    public function test_rejected_señas_and_unrelated_ones_never_match(): void
    {
        $pet = $this->caseWith();
        PetFeature::factory()->rejected()->embedded(self::EAR)->create(['pet_id' => $pet->id]);
        PetFeature::factory()->embedded(self::CHEST)->create(['pet_id' => $pet->id]);

        $this->assertSame([], $this->rankedIds($this->featureQuery([['oreja', self::EAR]])));
    }

    public function test_a_seña_whose_photo_is_no_longer_public_is_hidden(): void
    {
        $pet = $this->caseWith();
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $pet->id, 'media_id' => 999999999]);

        $this->assertSame([], $this->rankedIds($this->featureQuery([['oreja', self::EAR]])));
    }

    public function test_a_side_mismatch_weakens_but_does_not_drop_a_match(): void
    {
        $same = $this->caseWith();
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $same->id, 'side' => PetFeatureSide::Left]);

        $mirrored = $this->caseWith();
        PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $mirrored->id, 'side' => PetFeatureSide::Right]);

        $this->assertSame([$same->id, $mirrored->id], $this->rankedIds($this->featureQuery([['oreja izquierda caída', self::EAR, PetFeatureSide::Left]])));
    }

    public function test_rows_without_a_vector_still_match_by_their_words(): void
    {
        $pet = $this->caseWith();
        PetFeature::factory()->create(['pet_id' => $pet->id, 'text' => 'mancha marrón alrededor del ojo']);

        $outcome = app(PetFeatureSearch::class)->search($this->featureQuery([['mancha marron en el ojo', self::EAR]]));

        $this->assertSame([$pet->id], $outcome['results']->pluck('pet.id')->all());
    }

    public function test_the_candidate_cap_is_reported(): void
    {
        PetFeatureSettings::fake(['enabled' => true, 'minConfidence' => 7, 'maxFeatures' => 8, 'maxPhotos' => 4, 'candidateCap' => 1]);

        foreach (range(1, 2) as $ignored) {
            PetFeature::factory()->embedded(self::EAR)->create(['pet_id' => $this->caseWith()->id]);
        }

        $outcome = app(PetFeatureSearch::class)->search($this->featureQuery([['oreja', self::EAR]]));

        $this->assertTrue($outcome['capped']);
        $this->assertSame(1, $outcome['candidates']);
    }

    public function test_free_text_splits_into_one_phrase_per_seña(): void
    {
        $this->assertSame(
            ['oreja derecha con muesca', 'mancha blanca en el pecho', 'cola corta'],
            PetFeatureSearch::splitPhrases("Oreja derecha con muesca, mancha blanca en el pecho;\ncola corta.")
        );
    }
}
