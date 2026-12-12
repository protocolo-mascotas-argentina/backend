<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignFoundPetTest extends TestCase
{
    use DatabaseTransactions;

    private function makeFoundPet(?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'found_at' => now()->subDays(3),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    public function test_found_pet_renders_redesign_with_found_semantics(): void
    {
        $pet = $this->makeFoundPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Busca a su familia')
            ->assertSee('Se encontró')
            ->assertSee('¿La reconocés?')
            ->assertSee('mascota encontrada');
    }

    public function test_found_pet_does_not_show_lost_only_copy(): void
    {
        $pet = $this->makeFoundPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Se perdió')
            ->assertDontSee('¿Viste a Rocco?')
            ->assertDontSee('data-nav="Sumar ayuda"', false);
    }

    public function test_found_pet_owner_sees_management_tools(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeFoundPet($owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Avisar el reencuentro');
    }
}
