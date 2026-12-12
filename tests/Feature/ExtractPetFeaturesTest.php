<?php

namespace Tests\Feature;

use App\Actions\ExtractPetFeatures;
use App\Ai\Agents\PetFeaturesAgent;
use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetFeatureSource;
use App\Enums\PetFeatureStatus;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Settings\PetFeatureSettings;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ExtractPetFeatures::class)]
class ExtractPetFeaturesTest extends TestCase
{
    use DatabaseTransactions;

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

        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));
    }

    private function lostPet(string $description = 'Tiene una manchita negra en la lengua.'): Pet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'description' => $description,
        ]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'additional_notes' => null,
        ]);

        return $pet->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $features
     */
    private function fakeAgent(array $features): void
    {
        PetFeaturesAgent::fake([['features' => $features, 'notes' => '']]);
    }

    public function test_it_stores_confident_features_and_drops_weak_ones(): void
    {
        $this->fakeAgent([
            ['region' => 'cabeza', 'side' => 'ninguno', 'text' => 'Manchita negra en la lengua', 'confidence' => 9, 'photo' => 0],
            ['region' => 'patas', 'side' => 'izquierda', 'text' => 'uña blanca', 'confidence' => 4, 'photo' => 0],
            ['region' => 'nariz', 'side' => 'ninguno', 'text' => 'región inválida', 'confidence' => 10, 'photo' => 0],
        ]);

        $pet = $this->lostPet();

        $result = app(ExtractPetFeatures::class)->execute($pet);

        $this->assertSame('extracted', $result['status']);
        $this->assertSame(1, $result['saved']);

        $feature = PetFeature::query()->where('pet_id', $pet->id)->sole();
        $this->assertSame('manchita negra en la lengua', $feature->text);
        $this->assertSame(PetFeatureRegion::Head, $feature->region);
        $this->assertNull($feature->side);
        $this->assertSame(PetFeatureSource::Text, $feature->source);
        $this->assertSame(PetFeatureStatus::Suggested, $feature->status);
        $this->assertNotNull($feature->vector);

        $pet->refresh();
        $this->assertNotNull($pet->features_extracted_at);
        $this->assertNotNull($pet->features_fingerprint);
    }

    public function test_it_caps_the_number_of_features_keeping_the_most_confident(): void
    {
        PetFeatureSettings::fake(['enabled' => true, 'minConfidence' => 7, 'maxFeatures' => 2, 'maxPhotos' => 4, 'candidateCap' => 3000]);

        $this->fakeAgent([
            ['region' => 'cabeza', 'side' => 'derecha', 'text' => 'oreja con muesca', 'confidence' => 8, 'photo' => 0],
            ['region' => 'cola', 'side' => 'ninguno', 'text' => 'punta de la cola blanca', 'confidence' => 10, 'photo' => 0],
            ['region' => 'cuerpo', 'side' => 'ninguno', 'text' => 'cicatriz en el lomo', 'confidence' => 9, 'photo' => 0],
        ]);

        $pet = $this->lostPet();

        app(ExtractPetFeatures::class)->execute($pet);

        $this->assertEqualsCanonicalizing(
            ['punta de la cola blanca', 'cicatriz en el lomo'],
            PetFeature::query()->where('pet_id', $pet->id)->pluck('text')->all()
        );
    }

    public function test_a_second_run_with_the_same_inputs_is_skipped(): void
    {
        $this->fakeAgent([
            ['region' => 'cabeza', 'side' => 'ninguno', 'text' => 'manchita negra en la lengua', 'confidence' => 9, 'photo' => 0],
        ]);

        $pet = $this->lostPet();
        app(ExtractPetFeatures::class)->execute($pet);

        $result = app(ExtractPetFeatures::class)->execute($pet->fresh());

        $this->assertSame('unchanged', $result['status']);
        PetFeaturesAgent::assertPromptedTimes(1);
    }

    public function test_a_run_that_found_nothing_is_not_paid_for_again(): void
    {
        $this->fakeAgent([]);

        $pet = $this->lostPet();
        app(ExtractPetFeatures::class)->execute($pet);

        $this->assertSame('unchanged', app(ExtractPetFeatures::class)->execute($pet->fresh())['status']);
        $this->assertSame(0, PetFeature::query()->where('pet_id', $pet->id)->count());
    }

    public function test_a_changed_description_makes_it_run_again(): void
    {
        $this->fakeAgent([]);

        $pet = $this->lostPet();
        app(ExtractPetFeatures::class)->execute($pet);

        $pet->update(['description' => 'Le falta un pedacito de la oreja izquierda.']);

        $this->assertSame('extracted', app(ExtractPetFeatures::class)->execute($pet->fresh())['status']);
        PetFeaturesAgent::assertPromptedTimes(2);
    }

    public function test_forcing_replaces_only_unreviewed_ai_rows(): void
    {
        $pet = $this->lostPet();

        $suggested = PetFeature::factory()->create(['pet_id' => $pet->id, 'text' => 'vieja sugerencia']);
        $confirmed = PetFeature::factory()->confirmed()->create(['pet_id' => $pet->id, 'text' => 'oreja con muesca']);
        $moderator = PetFeature::factory()->confirmed()->create(['pet_id' => $pet->id, 'source' => PetFeatureSource::Moderator, 'text' => 'diente que asoma']);
        $rejected = PetFeature::factory()->rejected()->create(['pet_id' => $pet->id, 'text' => 'mancha en el ojo']);

        $this->fakeAgent([
            ['region' => 'cabeza', 'side' => 'derecha', 'text' => 'Oreja con muesca', 'confidence' => 9, 'photo' => 0],
            ['region' => 'cabeza', 'side' => 'izquierda', 'text' => 'mancha en el ojo', 'confidence' => 9, 'photo' => 0],
            ['region' => 'cola', 'side' => 'ninguno', 'text' => 'cola cortita', 'confidence' => 9, 'photo' => 0],
        ]);

        app(ExtractPetFeatures::class)->execute($pet, force: true);

        $this->assertModelMissing($suggested);
        $this->assertModelExists($confirmed);
        $this->assertModelExists($moderator);
        $this->assertModelExists($rejected);

        $this->assertEqualsCanonicalizing(
            ['oreja con muesca', 'diente que asoma', 'mancha en el ojo', 'cola cortita'],
            PetFeature::query()->where('pet_id', $pet->id)->pluck('text')->all()
        );
        $this->assertSame(1, PetFeature::query()->where('pet_id', $pet->id)->where('status', PetFeatureStatus::Suggested->value)->count());
    }

    public function test_rejected_features_are_handed_to_the_model_as_do_not_repeat(): void
    {
        $pet = $this->lostPet();
        PetFeature::factory()->rejected()->create(['pet_id' => $pet->id, 'text' => 'mancha en el ojo']);

        $this->fakeAgent([]);

        app(ExtractPetFeatures::class)->execute($pet);

        PetFeaturesAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, '- mancha en el ojo'));
    }

    public function test_it_reads_the_side_from_the_animal(): void
    {
        $this->fakeAgent([
            ['region' => 'cabeza', 'side' => 'izquierda', 'text' => 'oreja caída', 'confidence' => 9, 'photo' => 0],
        ]);

        $pet = $this->lostPet();
        app(ExtractPetFeatures::class)->execute($pet);

        $this->assertSame(PetFeatureSide::Left, PetFeature::query()->where('pet_id', $pet->id)->sole()->side);
    }

    public function test_a_case_without_photos_or_description_is_not_sent(): void
    {
        $this->fakeAgent([]);

        $pet = $this->lostPet('');
        $result = app(ExtractPetFeatures::class)->execute($pet);

        $this->assertSame('empty', $result['status']);
        PetFeaturesAgent::assertNeverPrompted();
        $this->assertNotNull($pet->fresh()->features_extracted_at);
    }

    public function test_nothing_runs_while_switched_off(): void
    {
        PetFeatureSettings::fake(['enabled' => false, 'minConfidence' => 7, 'maxFeatures' => 8, 'maxPhotos' => 4, 'candidateCap' => 3000]);
        $this->fakeAgent([]);

        $result = app(ExtractPetFeatures::class)->execute($this->lostPet());

        $this->assertSame('disabled', $result['status']);
        PetFeaturesAgent::assertNeverPrompted();
    }

    public function test_an_agent_failure_keeps_existing_rows(): void
    {
        $pet = $this->lostPet();
        $existing = PetFeature::factory()->create(['pet_id' => $pet->id]);

        PetFeaturesAgent::fake(fn () => throw new \RuntimeException('timeout'));

        $result = app(ExtractPetFeatures::class)->execute($pet);

        $this->assertSame('error', $result['status']);
        $this->assertModelExists($existing);
        $this->assertNull($pet->fresh()->features_extracted_at);
    }
}
