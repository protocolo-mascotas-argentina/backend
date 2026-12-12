<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileShopWidgetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lost_pet_profile_displays_shop_widget(): void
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
            ->assertViewHas('ownerToolsCount', 2)
            ->assertSee('App de Seguimiento')
            ->assertSee(route('seguimiento.pet', ['petId' => $pet->id]), false)
            ->assertSee('Tienda Solidaria')
            ->assertSee(route('store.shop.index'), false);
    }

    public function test_found_pet_profile_displays_shop_widget(): void
    {
        $pet = Pet::factory()->create();
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->get(route('pet.profile', $pet));

        $response
            ->assertOk()
            ->assertViewHas('isOwner', false)
            ->assertViewHas('ownerToolsCount', 0)
            ->assertSee('App de Seguimiento')
            ->assertSee(route('seguimiento.pet', ['petId' => $pet->id]), false)
            ->assertSee('Tienda Solidaria')
            ->assertSee(route('store.shop.index'), false);
    }

    public function test_seen_pet_profile_displays_shop_widget(): void
    {
        $pet = Pet::factory()->create();
        SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->get(route('pet.profile', $pet));

        $response
            ->assertOk()
            ->assertViewHas('isOwner', false)
            ->assertViewHas('ownerToolsCount', 0)
            ->assertSee('App de Seguimiento')
            ->assertSee(route('seguimiento.pet', ['petId' => $pet->id]), false)
            ->assertSee('Tienda Solidaria')
            ->assertSee(route('store.shop.index'), false);
    }
}
