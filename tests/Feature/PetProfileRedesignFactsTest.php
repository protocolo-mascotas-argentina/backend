<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\Breed;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignFactsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $petAttributes
     * @param  array<string, mixed>  $lostPetAttributes
     */
    private function makeLostPet(array $petAttributes = [], array $lostPetAttributes = []): Pet
    {
        $breed = Breed::create(['species' => Species::DOG->value, 'name' => 'Caniche', 'popularity' => 1, 'enabled' => true]);

        $pet = Pet::factory()->create(array_merge([
            'name' => 'Toby',
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'size' => 3,
            'coat_length' => 1,
            'tail_length' => 1,
            'is_neutered' => Neutered::YES->value,
            'idtag' => IdTag::NO->value,
            'is_pure_bred' => true,
            'breed' => 'Caniche',
            'breed_id' => $breed->id,
            'collar' => null,
            'collar_description' => null,
        ], $petAttributes));

        LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
        ], $lostPetAttributes));

        return $pet->refresh();
    }

    public function test_public_facts_render_species_coat_tail_and_expiry(): void
    {
        $pet = $this->makeLostPet([], ['expires_at' => now()->addDays(30)->setDate(2026, 9, 15)]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Canino')
            ->assertSee('Pelo corto')
            ->assertSee('Con cola (natural)')
            ->assertSee('Vencimiento')
            ->assertSee('15/09/2026');
    }

    public function test_expiry_falls_back_when_post_never_expires(): void
    {
        $pet = $this->makeLostPet([], ['expires_at' => null]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Sin vencimiento');
    }

    public function test_neutered_and_id_tag_are_hidden_from_guests(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Esterilizada')
            ->assertDontSee('Chapita');
    }

    public function test_neutered_and_id_tag_are_visible_to_authenticated_users(): void
    {
        $pet = $this->makeLostPet();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Esterilizada')
            ->assertSee('Chapita')
            ->assertSee('Sin chapita');
    }

    public function test_pure_bred_pets_are_flagged_as_pedigree(): void
    {
        $pet = $this->makeLostPet(['is_pure_bred' => true]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Caniche')
            ->assertSee('Pedigree');
    }

    public function test_mixed_breed_pets_are_flagged_as_cruza(): void
    {
        $pet = $this->makeLostPet(['is_pure_bred' => false]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Cruza')
            ->assertDontSee('Pedigree');
    }

    public function test_uncategorized_breed_shows_pending_warning(): void
    {
        $pet = $this->makeLostPet(['breed' => null, 'breed_id' => null]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Raza indeterminada')
            ->assertSee('pendiente categorizar');
    }

    public function test_categorized_breed_hides_pending_warning(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('pendiente categorizar');
    }

    public function test_publisher_username_is_shown(): void
    {
        $owner = User::factory()->create(['username' => 'vecina_ana']);
        $pet = $this->makeLostPet([], ['user_id' => $owner->id]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Publicado por')
            ->assertSee('vecina_ana');
    }

    public function test_anonymous_post_shows_anonimo_as_publisher(): void
    {
        $pet = $this->makeLostPet([], ['user_id' => null]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Anónimo');
    }

    public function test_pet_description_is_rendered(): void
    {
        $pet = $this->makeLostPet(['description' => 'Tiene una mancha blanca en el pecho.']);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Tiene una mancha blanca en el pecho.');
    }

    public function test_tags_are_rendered_as_chips(): void
    {
        $pet = $this->makeLostPet();
        $pet->attachTags(['zona-norte', 'urgente']);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Etiquetas')
            ->assertSee('zona-norte')
            ->assertSee('urgente');
    }
}
