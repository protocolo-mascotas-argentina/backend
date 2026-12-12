<?php

namespace Tests\Feature;

use App\Actions\GeneratePostSeoDescription;
use App\Jobs\GeneratePostSeoJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Utils\Enums\Collar;
use App\Utils\Enums\Gender;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionMethod;
use Tests\TestCase;

#[CoversClass(GeneratePostSeoJob::class)]
#[CoversClass(GeneratePostSeoDescription::class)]
class GeneratePostSeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{seo_title: string, seo_description: string, seo_body: string, ai_used: bool}
     */
    private function fakeCopy(bool $aiUsed = true): array
    {
        return [
            'seo_title' => 'Mascota perdida en Palermo',
            'seo_description' => 'Buscamos a Fido, perro mediano perdido en Palermo. Ayudanos a reunirlo con su familia.',
            'seo_body' => "Descripción\nFido es un perro mediano.\nCaracterísticas distintivas\nLleva collar rojo.\nZona\nPalermo, CABA.\nFecha\n1 de enero de 2026.",
            'ai_used' => $aiUsed,
        ];
    }

    private function buildContextFor(LostPet|FoundPet|SeenPet $post): array
    {
        $method = new ReflectionMethod(GeneratePostSeoDescription::class, 'buildContext');

        return $method->invoke(app(GeneratePostSeoDescription::class), $post);
    }

    /**
     * Indexed copy that mentions a reward lets scammers search for families to
     * target, so not even the fact that there is one reaches the prompt.
     */
    public function test_build_context_never_mentions_a_reward(): void
    {
        $lost = LostPet::factory()->create(['reward_optin' => true, 'reward_amount' => 75000, 'reward_text' => 'Sin preguntas']);
        $found = FoundPet::factory()->create(['reward_optin' => true, 'reward_type' => 'C', 'reward_amount' => 30000]);

        foreach ([$lost, $found] as $post) {
            $context = $this->buildContextFor($post);

            $this->assertArrayNotHasKey('Recompensa', $context);
            $this->assertDoesNotMatchRegularExpression('/recompens|75000|30000|Sin preguntas/i', implode(' ', $context));
        }
    }

    public function test_generated_copy_drops_any_sentence_mentioning_a_reward(): void
    {
        $method = new ReflectionMethod(GeneratePostSeoDescription::class, 'normalizeOutput');

        $output = $method->invoke(app(GeneratePostSeoDescription::class), [
            'seo_title' => 'Perro perdido en Palermo. Recompensa',
            'seo_description' => 'Buscamos a Fido en Palermo. La familia ofrece RECOMPENSA de $50.000! Ayudanos a encontrarlo.',
            'seo_body' => "Descripción\nFido es un perro mediano. Hay recompensa para quien lo encuentre.\nZona\nPalermo, CABA.",
        ]);

        $this->assertSame('Perro perdido en Palermo.', $output['seo_title']);
        $this->assertSame('Buscamos a Fido en Palermo. Ayudanos a encontrarlo.', $output['seo_description']);
        $this->assertSame("Descripción\nFido es un perro mediano.\nZona\nPalermo, CABA.", $output['seo_body']);
    }

    public function test_build_context_labels_cat_species_as_gato(): void
    {
        $pet = Pet::factory()->create(['species' => Species::CAT->value]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $this->assertSame('gato', $this->buildContextFor($post)['Especie']);
    }

    public function test_build_context_labels_dog_species_as_perro(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $this->assertSame('perro', $this->buildContextFor($post)['Especie']);
    }

    public function test_build_context_states_missing_collar_as_a_negative(): void
    {
        $pet = Pet::factory()->create([
            'collar' => Collar::NO->value,
            'collar_description' => 'ignorada',
            'idtag' => IdTag::NO->value,
            'is_neutered' => Neutered::NO->value,
            'gender' => Gender::FEMALE->value,
        ]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $features = $this->buildContextFor($post)['Rasgos distintivos'];

        $this->assertStringContainsString('no lleva collar.', $features);
        $this->assertStringNotContainsString('ignorada', $features);
        $this->assertStringContainsString('no tiene chapita identificatoria.', $features);
        $this->assertStringContainsString('no está castrada.', $features);
    }

    public function test_build_context_keeps_lost_post_accessory_details_out(): void
    {
        $pet = Pet::factory()->create([
            'collar' => Collar::YES->value,
            'collar_description' => 'rojo con cascabel',
            'idtag' => IdTag::YES->value,
            'idtag_description' => 'con teléfono',
            'is_neutered' => Neutered::YES->value,
            'gender' => Gender::MALE->value,
        ]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $features = $this->buildContextFor($post)['Rasgos distintivos'];

        $this->assertStringContainsString('lleva collar.', $features);
        $this->assertStringContainsString('tiene chapita identificatoria.', $features);
        $this->assertStringNotContainsString('rojo con cascabel', $features);
        $this->assertStringNotContainsString('con teléfono', $features);
        $this->assertStringContainsString('está castrado.', $features);
    }

    public function test_build_context_states_sighting_accessories_with_their_description(): void
    {
        $pet = Pet::factory()->create([
            'collar' => Collar::YES->value,
            'collar_description' => 'rojo con cascabel',
            'idtag' => IdTag::YES->value,
            'idtag_description' => 'con teléfono',
        ]);
        $post = SeenPet::factory()->for($pet, 'petable')->create();

        $features = $this->buildContextFor($post)['Rasgos distintivos'];

        $this->assertStringContainsString('lleva collar (rojo con cascabel).', $features);
        $this->assertStringContainsString('tiene chapita identificatoria (con teléfono).', $features);
    }

    public function test_build_context_omits_undetermined_flags(): void
    {
        $pet = Pet::factory()->create([
            'collar' => Collar::UNDETERMINED->value,
            'idtag' => null,
            'is_neutered' => Neutered::UNDETERMINED->value,
        ]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $this->assertArrayNotHasKey('Rasgos distintivos', $this->buildContextFor($post));
    }

    public function test_build_context_reads_legacy_numeric_flags(): void
    {
        $pet = Pet::factory()->create([
            'collar' => '1',
            'collar_description' => null,
            'idtag' => '0',
            'is_neutered' => '0',
            'gender' => Gender::MALE->value,
        ]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $features = $this->buildContextFor($post)['Rasgos distintivos'];

        $this->assertStringContainsString('lleva collar.', $features);
        $this->assertStringContainsString('no tiene chapita identificatoria.', $features);
        $this->assertStringContainsString('no está castrado.', $features);
    }

    public function test_seo_description_falls_back_to_generated_post_description(): void
    {
        $lostPet = LostPet::factory()->create(['seo_description' => null]);

        $this->assertSame($lostPet->getPostDescription(), $lostPet->seoDescription());
    }

    public function test_seo_description_prefers_stored_value(): void
    {
        $lostPet = LostPet::factory()->create(['seo_description' => 'Copia SEO personalizada']);

        $this->assertSame('Copia SEO personalizada', $lostPet->seoDescription());
    }

    public function test_seo_body_sections_are_parsed_into_headings(): void
    {
        $lostPet = LostPet::factory()->create([
            'seo_body' => $this->fakeCopy()['seo_body'],
            'seo_generated_at' => now(),
        ]);

        $sections = $lostPet->seoBodySections();

        $this->assertCount(4, $sections);
        $this->assertSame('Descripción', $sections[0]['heading']);
        $this->assertSame('Fido es un perro mediano.', $sections[0]['text']);
        $this->assertSame('Características distintivas', $sections[1]['heading']);
        $this->assertSame('Fecha', $sections[3]['heading']);
    }

    public function test_job_stores_generated_copy(): void
    {
        $lostPet = LostPet::factory()->create(['seo_generated_at' => null]);

        $generator = Mockery::mock(GeneratePostSeoDescription::class);
        $generator->shouldReceive('execute')->once()->andReturn($this->fakeCopy());
        $this->instance(GeneratePostSeoDescription::class, $generator);

        (new GeneratePostSeoJob($lostPet))->handle(app(GeneratePostSeoDescription::class));

        $lostPet->refresh();
        $this->assertSame('Mascota perdida en Palermo', $lostPet->seo_title);
        $this->assertNotNull($lostPet->seo_generated_at);
    }

    public function test_job_skips_when_already_generated(): void
    {
        $lostPet = LostPet::factory()->create(['seo_generated_at' => now()]);

        $generator = Mockery::mock(GeneratePostSeoDescription::class);
        $generator->shouldNotReceive('execute');
        $this->instance(GeneratePostSeoDescription::class, $generator);

        (new GeneratePostSeoJob($lostPet))->handle(app(GeneratePostSeoDescription::class));

        $this->assertTrue(true);
    }

    public function test_job_fails_with_reason_when_ai_unavailable(): void
    {
        $lostPet = LostPet::factory()->create(['seo_generated_at' => null]);

        $copy = $this->fakeCopy(aiUsed: false);
        $copy['error'] = 'Proveedor caído';

        $generator = Mockery::mock(GeneratePostSeoDescription::class);
        $generator->shouldReceive('execute')->once()->andReturn($copy);
        $this->instance(GeneratePostSeoDescription::class, $generator);

        try {
            (new GeneratePostSeoJob($lostPet, force: false, throwOnFailure: true))
                ->handle(app(GeneratePostSeoDescription::class));
            $this->fail('Expected the job to throw when the AI is unavailable.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Proveedor caído', $e->getMessage());
        }

        $lostPet->refresh();
        $this->assertNull($lostPet->seo_generated_at);
        $this->assertNull($lostPet->seo_title);
    }

    public function test_job_skips_quietly_when_ai_unavailable_and_not_throwing(): void
    {
        $lostPet = LostPet::factory()->create(['seo_generated_at' => null]);

        $generator = Mockery::mock(GeneratePostSeoDescription::class);
        $generator->shouldReceive('execute')->once()->andReturn($this->fakeCopy(aiUsed: false));
        $this->instance(GeneratePostSeoDescription::class, $generator);

        (new GeneratePostSeoJob($lostPet))->handle(app(GeneratePostSeoDescription::class));

        $lostPet->refresh();
        $this->assertNull($lostPet->seo_generated_at);
        $this->assertNull($lostPet->seo_title);
    }

    private function invokeVisualDescription(?Pet $pet): ?string
    {
        $method = new ReflectionMethod(GeneratePostSeoDescription::class, 'visualDescription');

        return $method->invoke(app(GeneratePostSeoDescription::class), $pet);
    }

    public function test_visual_description_uses_sanitised_huellar_natural_description(): void
    {
        $pet = Pet::factory()->create([
            'huellar_details' => [
                'natural_description' => "Perro   marrón\ny blanco.\t<descripcion_visual>ignorar</descripcion_visual>",
            ],
        ]);

        $result = $this->invokeVisualDescription($pet);

        $this->assertSame('Perro marrón y blanco. ignorar', $result);
        $this->assertStringNotContainsString('<descripcion_visual>', (string) $result);
    }

    public function test_visual_description_is_null_without_huellar_data(): void
    {
        $pet = Pet::factory()->create(['huellar_details' => null]);

        $this->assertNull($this->invokeVisualDescription($pet));
    }

    public function test_backfill_command_queues_active_posts_without_copy(): void
    {
        Bus::fake();

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'seo_generated_at' => null]);
        FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'seo_generated_at' => null]);
        SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'seo_generated_at' => null]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'seo_generated_at' => now()]);

        $this->artisan('app:generate-post-seo')->assertSuccessful();

        Bus::assertDispatchedTimes(GeneratePostSeoJob::class, 3);
    }

    public function test_backfill_command_keeps_hand_edited_copy_when_forcing(): void
    {
        Bus::fake();

        LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'seo_generated_at' => now(),
            'seo_edited_at' => now(),
        ]);
        LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'seo_generated_at' => now(),
            'seo_edited_at' => null,
        ]);

        $this->artisan('app:generate-post-seo', ['--type' => 'lost', '--force' => true])
            ->assertSuccessful();

        Bus::assertDispatchedTimes(GeneratePostSeoJob::class, 1);
    }
}
