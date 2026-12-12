<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileOwnerToolsContextTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_receives_owner_context_defaults_on_pet_profile(): void
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->addDays(10),
        ]);

        $response = $this->get(route('pet.profile', $pet));

        $response
            ->assertOk()
            ->assertViewHas('isOwner', false)
            ->assertViewHas('ownerToolsCount', 2);
    }

    public function test_owner_receives_owner_context_on_pet_profile(): void
    {
        /** @var User $owner */
        $owner = User::factory()->create();
        $pet = Pet::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
            'expires_at' => now()->addDays(10),
        ]);

        $response = $this->actingAs($owner)->get(route('pet.profile', $pet));

        $response
            ->assertOk()
            ->assertViewHas('isOwner', true)
            ->assertViewHas('ownerToolsCount', 2);
    }
}
