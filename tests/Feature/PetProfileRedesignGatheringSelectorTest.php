<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignGatheringSelectorTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    public function test_owner_sees_the_gathering_selector(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Agregar agrupación')
            ->assertSee('data-nav="Sumar ayuda"', false)
            ->assertSee(route('gatherings.index'), false);
    }

    public function test_guest_does_not_see_the_gathering_selector(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Agregar agrupación')
            ->assertDontSee('data-nav="Sumar ayuda"', false);
    }

    public function test_non_owner_user_does_not_see_the_gathering_selector(): void
    {
        $pet = $this->makeLostPet();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Agregar agrupación');
    }

    public function test_already_assigned_gatherings_are_passed_to_the_selector(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);

        $gathering = Gathering::factory()->create();
        $pet->lostPet->gatherings()->attach($gathering->id, ['status' => 'active', 'assigned_at' => now()]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('Agregar agrupación')
            ->assertSee('['.$gathering->id.']', false);
    }
}
