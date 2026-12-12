<?php

namespace Tests\Feature;

use App\Actions\ChangePetSpecies;
use App\Http\Controllers\Admin\ChangePetSpeciesController;
use App\Http\Controllers\Admin\ChangeSubmissionSpeciesController;
use App\Jobs\GeneratePostSeoJob;
use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ChangePetSpecies::class)]
#[CoversClass(ChangePetSpeciesController::class)]
#[CoversClass(ChangeSubmissionSpeciesController::class)]
class ChangeSpeciesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
        Bus::fake([GeneratePostSeoJob::class]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');

        return $admin;
    }

    private function lostDog(array $petAttributes = []): LostPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, ...$petAttributes]);

        return LostPet::factory()->create([
            'species' => Species::DOG->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);
    }

    private function submissionFor(?LostPet $post, FormType $type = FormType::LOST_DOG): FormSubmission
    {
        $submission = FormSubmission::factory()->create([
            'type' => $type->value,
            'form_id' => 'lost-dog-v1',
            'payload' => json_encode(['pet_name' => 'Michi', 'pet_breed' => 'Mestizo']),
        ]);

        if ($post !== null) {
            $submission->reportable()->associate($post);
            $submission->save();
        }

        return $submission;
    }

    private function foundPetOf(Species $species): FoundPet
    {
        $pet = Pet::factory()->create(['species' => $species->value]);

        return FoundPet::factory()->create([
            'species' => $species->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);
    }

    private function comparison(LostPet $lostPet, FoundPet $foundPet): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }

    public function test_guest_cannot_open_confirmation(): void
    {
        $lostPet = $this->lostDog();

        $this->get(route('admin.pets.species-confirm', $lostPet->petable))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $lostPet = $this->lostDog();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.pets.species-confirm', $lostPet->petable))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.pets.species', $lostPet->petable), ['species' => 'C', 'reason' => 'x'])
            ->assertForbidden();

        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'species' => 'D']);
    }

    public function test_admin_sees_confirmation_offering_the_other_species(): void
    {
        $lostPet = $this->lostDog(['name' => 'Firulais']);

        $this->actingAs($this->admin())
            ->get(route('admin.pets.species-confirm', $lostPet->petable))
            ->assertOk()
            ->assertSee('Corregir especie')
            ->assertSee('Firulais')
            ->assertSee('value="C"', false)
            ->assertDontSee('value="D"', false);
    }

    public function test_converting_a_dog_into_a_cat_fixes_every_copy_of_the_species(): void
    {
        config(['biz.poster_studio.seo_auto' => true]);
        $lostPet = $this->lostDog();
        $submission = $this->submissionFor($lostPet);
        $payloadBefore = $submission->payload;

        $this->actingAs($this->admin())
            ->post(route('admin.pets.species', $lostPet->petable), [
                'species' => Species::CAT->value,
                'reason' => 'Es un gato, se cargó en el formulario de perros',
            ])
            ->assertRedirect(route('admin.pets.edit', $lostPet->petable))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'species' => 'C']);
        $this->assertDatabaseHas('lost_pets', ['id' => $lostPet->id, 'species' => 'C']);

        $submission->refresh();
        $this->assertSame(FormType::LOST_CAT->value, $submission->type);
        $this->assertSame('lost-dog-v1', (string) $submission->form_id);
        $this->assertSame($payloadBefore, $submission->payload);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Pet::class,
            'subject_id' => $lostPet->petable_id,
        ]);

        Bus::assertDispatched(GeneratePostSeoJob::class);
    }

    public function test_converting_a_cat_into_a_dog_works_the_other_way(): void
    {
        $foundPet = $this->foundPetOf(Species::CAT);
        $submission = FormSubmission::factory()->create(['type' => FormType::FOUND_CAT->value]);
        $submission->reportable()->associate($foundPet);
        $submission->save();

        app(ChangePetSpecies::class)->forPet($foundPet->petable, Species::DOG, 'Es un perro');

        $this->assertDatabaseHas('pets', ['id' => $foundPet->petable_id, 'species' => 'D']);
        $this->assertDatabaseHas('found_pets', ['id' => $foundPet->id, 'species' => 'D']);
        $this->assertSame(FormType::FOUND_DOG->value, $submission->fresh()->type);
    }

    public function test_breed_from_the_other_catalogue_is_cleared(): void
    {
        $dogBreed = Breed::create(['species' => Species::DOG->value, 'name' => 'Caniche', 'popularity' => 1, 'enabled' => true]);
        $lostPet = $this->lostDog(['breed_id' => $dogBreed->id, 'breed' => 'Caniche', 'is_pure_bred' => true]);

        $summary = app(ChangePetSpecies::class)->forPet($lostPet->petable, Species::CAT, 'Es un gato');

        $this->assertTrue($summary['breed_cleared']);
        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'breed_id' => null, 'breed' => null]);
    }

    public function test_free_text_breed_without_catalogue_entry_is_kept(): void
    {
        $lostPet = $this->lostDog(['breed_id' => null, 'breed' => 'Mestizo']);

        $summary = app(ChangePetSpecies::class)->forPet($lostPet->petable, Species::CAT, 'Es un gato');

        $this->assertFalse($summary['breed_cleared']);
        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'breed' => 'Mestizo']);
    }

    public function test_comparisons_against_the_old_species_are_removed_unless_a_case_is_open(): void
    {
        $lostPet = $this->lostDog();

        $plain = $this->comparison($lostPet, $this->foundPetOf(Species::DOG));
        $withCase = $this->comparison($lostPet, $this->foundPetOf(Species::DOG));
        MatchCase::factory()->create([
            'pet_comparison_id' => $withCase->id,
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $withCase->found_pet_id,
        ]);
        $sameNewSpecies = $this->comparison($lostPet, $this->foundPetOf(Species::CAT));

        $seenDog = SeenPet::factory()->create([
            'species' => Species::DOG->value,
            'petable_type' => Pet::class,
            'petable_id' => Pet::factory()->create(['species' => Species::DOG->value])->id,
        ]);
        $sightseeing = PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenDog->id,
            'score' => 100,
            'match' => 90,
            'version' => 6,
            'distance' => 5,
        ]);

        $summary = app(ChangePetSpecies::class)->forPet($lostPet->petable, Species::CAT, 'Es un gato');

        $this->assertSame(2, $summary['comparisons_removed']);
        $this->assertSame(1, $summary['comparisons_kept']);
        $this->assertDatabaseMissing('pet_comparisons', ['id' => $plain->id]);
        $this->assertDatabaseHas('pet_comparisons', ['id' => $withCase->id]);
        $this->assertDatabaseHas('pet_comparisons', ['id' => $sameNewSpecies->id]);
        $this->assertDatabaseMissing('pet_sightseeings', ['id' => $sightseeing->id]);
    }

    public function test_same_species_is_rejected(): void
    {
        $lostPet = $this->lostDog();

        $this->actingAs($this->admin())
            ->post(route('admin.pets.species', $lostPet->petable), [
                'species' => Species::DOG->value,
                'reason' => 'Sin cambios',
            ])
            ->assertSessionHasErrors('species');
    }

    public function test_any_is_not_a_valid_target(): void
    {
        $lostPet = $this->lostDog();

        $this->actingAs($this->admin())
            ->post(route('admin.pets.species', $lostPet->petable), [
                'species' => Species::ANY->value,
                'reason' => 'Prueba',
            ])
            ->assertSessionHasErrors('species');

        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'species' => 'D']);
    }

    public function test_missing_reason_does_not_change_species(): void
    {
        $lostPet = $this->lostDog();

        $this->actingAs($this->admin())
            ->post(route('admin.pets.species', $lostPet->petable), ['species' => Species::CAT->value])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'species' => 'D']);
    }

    public function test_pending_submission_only_moves_its_type(): void
    {
        $submission = $this->submissionFor(null);
        $payloadBefore = $submission->payload;

        $this->actingAs($this->admin())
            ->get(route('admin.submissions.species-confirm', $submission))
            ->assertOk()
            ->assertSee('todavía no se publicó');

        $this->actingAs($this->admin())
            ->post(route('admin.submissions.species', $submission), [
                'species' => Species::CAT->value,
                'reason' => 'Es un gato',
            ])
            ->assertRedirect(route('admin.submissions.index'));

        $submission->refresh();
        $this->assertSame(FormType::LOST_CAT->value, $submission->type);
        $this->assertSame($payloadBefore, $submission->payload);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => FormSubmission::class,
            'subject_id' => $submission->id,
        ]);
    }

    public function test_published_submission_is_corrected_through_its_pet(): void
    {
        $lostPet = $this->lostDog();
        $submission = $this->submissionFor($lostPet);

        $this->actingAs($this->admin())
            ->post(route('admin.submissions.species', $submission), [
                'species' => Species::CAT->value,
                'reason' => 'Es un gato',
            ])
            ->assertRedirect(route('admin.submissions.index'));

        $this->assertSame(FormType::LOST_CAT->value, $submission->fresh()->type);
        $this->assertDatabaseHas('pets', ['id' => $lostPet->petable_id, 'species' => 'C']);
        $this->assertDatabaseHas('lost_pets', ['id' => $lostPet->id, 'species' => 'C']);
    }

    public function test_submission_for_any_pet_cannot_be_corrected(): void
    {
        $submission = $this->submissionFor(null, FormType::SEEN_PET);

        $this->actingAs($this->admin())
            ->get(route('admin.submissions.species-confirm', $submission))
            ->assertRedirect(route('admin.submissions.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->admin())
            ->post(route('admin.submissions.species', $submission), [
                'species' => Species::CAT->value,
                'reason' => 'Es un gato',
            ])
            ->assertRedirect(route('admin.submissions.index'))
            ->assertSessionHas('error');

        $this->assertSame(FormType::SEEN_PET->value, $submission->fresh()->type);
    }
}
