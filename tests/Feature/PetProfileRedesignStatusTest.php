<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignStatusTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(string $status): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => $status,
            'expires_at' => now()->addDays(10),
            'user_id' => User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    public function test_deceased_pet_renders_redesign_with_memorial_banner(): void
    {
        $pet = $this->makeLostPet(PostStatus::DECEASED->value);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Cruzó el Arcoíris')
            ->assertSee(route('pet.memorial', $pet), false);
    }

    public function test_desisted_pet_renders_redesign_with_finished_banner(): void
    {
        $pet = $this->makeLostPet(PostStatus::DESISTED->value);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Búsqueda Finalizada');
    }

    public function test_found_owner_can_mark_as_adopted(): void
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Rocco']);
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('Marcar como adoptada');
    }
}
