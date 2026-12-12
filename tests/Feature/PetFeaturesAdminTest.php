<?php

namespace Tests\Feature;

use App\Ai\Agents\PetFeaturesAgent;
use App\Enums\PetFeatureSource;
use App\Enums\PetFeatureStatus;
use App\Http\Controllers\Admin\PetFeaturesController;
use App\Http\Controllers\Admin\PetFeatureSearchController;
use App\Http\Controllers\Admin\PetFeatureSettingsController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Models\User;
use App\Settings\PetFeatureSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetFeaturesController::class)]
#[CoversClass(PetFeatureSearchController::class)]
#[CoversClass(PetFeatureSettingsController::class)]
class PetFeaturesAdminTest extends TestCase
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

        foreach (['view private pet details', 'manage pet features', 'system'] as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }

    private function staff(string ...$permissions): User
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function lostPet(): Pet
    {
        $pet = Pet::factory()->create(['species' => 'D', 'description' => 'Tiene una muesca en la oreja derecha.']);
        LostPet::factory()->create(['petable_type' => Pet::class, 'petable_id' => $pet->id]);

        return $pet;
    }

    public function test_only_staff_with_the_permission_see_a_pets_señas(): void
    {
        $pet = $this->lostPet();
        PetFeature::factory()->create(['pet_id' => $pet->id, 'text' => 'muesca en la oreja derecha']);

        $this->actingAs($this->staff())->get(route('admin.pet-features.show', $pet))->assertForbidden();

        $this->actingAs($this->staff('view private pet details'))
            ->get(route('admin.pet-features.show', $pet))
            ->assertOk()
            ->assertSee('muesca en la oreja derecha')
            ->assertDontSee('Extraer con IA');
    }

    public function test_the_public_profile_never_shows_a_seña(): void
    {
        $pet = $this->lostPet();
        PetFeature::factory()->create(['pet_id' => $pet->id, 'text' => 'cicatriz secreta en la panza']);

        $this->get(route('pet.profile', $pet))->assertOk()->assertDontSee('cicatriz secreta en la panza');
        $this->actingAs($pet->lostPet->user)->get(route('pet.profile', $pet))->assertOk()->assertDontSee('cicatriz secreta en la panza');
    }

    public function test_staff_extract_señas_from_the_page(): void
    {
        PetFeaturesAgent::fake([['features' => [
            ['region' => 'cabeza', 'side' => 'derecha', 'text' => 'muesca en la oreja', 'confidence' => 9, 'photo' => 0],
        ], 'notes' => '']]);

        $pet = $this->lostPet();
        $user = $this->staff('view private pet details', 'manage pet features');

        $this->actingAs($user)
            ->post(route('admin.pet-features.extract', $pet))
            ->assertRedirect(route('admin.pet-features.show', $pet))
            ->assertSessionHas('success');

        $this->assertSame(1, PetFeature::query()->where('pet_id', $pet->id)->count());
        $this->assertTrue(Activity::query()->where('description', 'extrajo señas particulares con IA')->where('causer_id', $user->id)->exists());
    }

    public function test_viewing_does_not_allow_extracting_or_editing(): void
    {
        $pet = $this->lostPet();
        $feature = PetFeature::factory()->create(['pet_id' => $pet->id]);
        $viewer = $this->staff('view private pet details');

        $this->actingAs($viewer)->post(route('admin.pet-features.extract', $pet))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.pet-features.store', $pet), ['region' => 'cabeza', 'text' => 'algo'])->assertForbidden();
        $this->actingAs($viewer)->patch(route('admin.pet-features.update', $feature), ['status' => 'rechazada'])->assertForbidden();
        PetFeaturesAgent::assertNeverPrompted();
    }

    public function test_staff_add_a_seña_by_hand(): void
    {
        $pet = $this->lostPet();
        $user = $this->staff('manage pet features');

        $this->actingAs($user)
            ->post(route('admin.pet-features.store', $pet), ['region' => 'patas', 'side' => 'izquierda', 'text' => 'Uña blanca en la pata'])
            ->assertRedirect(route('admin.pet-features.show', $pet));

        $feature = PetFeature::query()->where('pet_id', $pet->id)->sole();
        $this->assertSame('uña blanca en la pata', $feature->text);
        $this->assertSame(PetFeatureSource::Moderator, $feature->source);
        $this->assertSame(PetFeatureStatus::Confirmed, $feature->status);
        $this->assertSame($user->id, $feature->reviewed_by);
        $this->assertNotNull($feature->vector);
    }

    public function test_rewording_a_seña_confirms_and_re_embeds_it(): void
    {
        $pet = $this->lostPet();
        $feature = PetFeature::factory()->embedded([0, 1, 0, 0])->create(['pet_id' => $pet->id, 'text' => 'oreja rara']);

        $this->actingAs($this->staff('manage pet features'))
            ->patch(route('admin.pet-features.update', $feature), [
                'status' => 'confirmada',
                'region' => 'cabeza',
                'side' => 'derecha',
                'text' => 'muesca en la oreja',
            ])
            ->assertRedirect(route('admin.pet-features.show', $pet));

        $feature->refresh();
        $this->assertSame('muesca en la oreja', $feature->text);
        $this->assertSame(PetFeatureStatus::Confirmed, $feature->status);
        $this->assertNotNull($feature->reviewed_at);
        Embeddings::assertGenerated(fn (EmbeddingsPrompt $prompt): bool => str_contains($prompt->inputs[0], 'muesca en la oreja'));
    }

    public function test_rejecting_keeps_the_row(): void
    {
        $pet = $this->lostPet();
        $feature = PetFeature::factory()->create(['pet_id' => $pet->id]);

        $this->actingAs($this->staff('manage pet features'))
            ->patch(route('admin.pet-features.update', $feature), ['status' => 'rechazada'])
            ->assertRedirect();

        $this->assertSame(PetFeatureStatus::Rejected, $feature->fresh()->status);
    }

    public function test_the_search_page_finds_cases_and_logs_who_searched(): void
    {
        $found = Pet::factory()->create(['species' => 'D', 'name' => 'Firulais']);
        FoundPet::factory()->create(['petable_type' => Pet::class, 'petable_id' => $found->id]);
        PetFeature::factory()->embedded([1, 0, 0, 0])->create(['pet_id' => $found->id, 'text' => 'muesca en la oreja derecha']);

        $user = $this->staff('view private pet details');

        $this->actingAs($user)
            ->get(route('admin.pet-features.search', ['q' => 'oreja con muesca', 'species' => 'D']))
            ->assertOk()
            ->assertSee('Firulais')
            ->assertSee('muesca en la oreja derecha');

        $activity = Activity::query()->where('description', 'buscó casos por señas particulares')->where('causer_id', $user->id)->sole();
        $this->assertSame('oreja con muesca', $activity->properties['q']);
    }

    public function test_the_search_page_is_staff_only(): void
    {
        $this->get(route('admin.pet-features.search'))->assertRedirect();
        $this->actingAs($this->staff())->get(route('admin.pet-features.search'))->assertForbidden();
    }

    public function test_similar_cases_are_searched_from_a_pet_and_logged(): void
    {
        $lost = $this->lostPet();
        PetFeature::factory()->embedded([1, 0, 0, 0])->create(['pet_id' => $lost->id, 'text' => 'muesca en la oreja']);

        $found = Pet::factory()->create(['species' => 'D', 'name' => 'Encontradito']);
        FoundPet::factory()->create(['petable_type' => Pet::class, 'petable_id' => $found->id]);
        PetFeature::factory()->embedded([1, 0, 0, 0])->create(['pet_id' => $found->id, 'text' => 'oreja con una muesca']);

        $this->actingAs($this->staff('view private pet details'))
            ->get(route('admin.pet-features.show', ['pet' => $lost, 'parecidas' => 1, 'todas' => 1]))
            ->assertOk()
            ->assertSee('Encontradito')
            ->assertSee('oreja con una muesca');

        $this->assertTrue(Activity::query()->where('description', 'buscó casos con señas parecidas')->exists());
    }

    public function test_settings_are_system_only_and_save(): void
    {
        $this->actingAs($this->staff('manage pet features'))->get(route('admin.pet-features.settings'))->assertForbidden();

        $system = $this->staff('system');
        $this->actingAs($system)->get(route('admin.pet-features.settings'))->assertOk()->assertSee('Señas particulares activas');

        $this->actingAs($system)
            ->put(route('admin.pet-features.settings.update'), [
                'enabled' => '0',
                'min_confidence' => 8,
                'max_features' => 6,
                'max_photos' => 3,
                'candidate_cap' => 2000,
            ])
            ->assertRedirect(route('admin.pet-features.settings'));

        $settings = app(PetFeatureSettings::class);
        $this->assertFalse($settings->enabled);
        $this->assertSame(8, $settings->minConfidence);
        $this->assertSame(2000, $settings->candidateCap);
    }
}
