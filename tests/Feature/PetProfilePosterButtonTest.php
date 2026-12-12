<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfilePosterButtonTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
    }

    private function lostPet(?User $owner = null): Pet
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id ?? User::factory(),
            'expires_at' => now()->addDays(10),
        ]);

        return $pet;
    }

    public function test_admin_sees_poster_buttons_on_profile(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        $pet = $this->lostPet();

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canGeneratePoster', true)
            ->assertSee('Generar cartel clásico');
    }

    public function test_owner_sees_poster_buttons_on_profile(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPet($owner);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canGeneratePoster', true)
            ->assertSee('Generar cartel clásico');
    }

    public function test_guest_does_not_see_poster_buttons_on_profile(): void
    {
        $pet = $this->lostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canGeneratePoster', false)
            ->assertDontSee('Generar cartel clásico');
    }

    public function test_admin_does_not_see_buttons_when_photo_is_invalid(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        $pet = $this->lostPet();
        $pet->markPhotoAsInvalid('Texto sobre la foto');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canGeneratePoster', false)
            ->assertDontSee('Generar cartel clásico');
    }
}
