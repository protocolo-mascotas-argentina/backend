<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\RenamePetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(RenamePetController::class)]
class RenamePetControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');

        return $admin;
    }

    public function test_guest_cannot_open_confirmation(): void
    {
        $lostPet = LostPet::factory()->create();

        $this->get(route('admin.pets.rename-confirm', $lostPet->petable))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $lostPet = LostPet::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.pets.rename-confirm', $lostPet->petable))
            ->assertForbidden();
    }

    public function test_admin_sees_confirmation_page(): void
    {
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['name' => 'Firulais']);

        $this->actingAs($this->admin())
            ->get(route('admin.pets.rename-confirm', $lostPet->petable))
            ->assertOk()
            ->assertSee('Renombrar mascota')
            ->assertSee('Firulais');
    }

    public function test_missing_reason_does_not_rename(): void
    {
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['name' => 'Firulais']);
        $pet = $lostPet->petable;

        $this->actingAs($this->admin())
            ->post(route('admin.pets.rename', $pet), [
                'name' => 'Bobby',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('pets', ['id' => $pet->id, 'name' => 'Firulais']);
    }

    public function test_missing_name_does_not_rename(): void
    {
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['name' => 'Firulais']);
        $pet = $lostPet->petable;

        $this->actingAs($this->admin())
            ->post(route('admin.pets.rename', $pet), [
                'reason' => 'Nombre incorrecto',
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('pets', ['id' => $pet->id, 'name' => 'Firulais']);
    }

    public function test_same_name_is_rejected(): void
    {
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['name' => 'Firulais']);
        $pet = $lostPet->petable;

        $this->actingAs($this->admin())
            ->post(route('admin.pets.rename', $pet), [
                'name' => 'Firulais',
                'reason' => 'Sin cambios',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_renames_pet_and_post_model(): void
    {
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['name' => 'Firulais']);
        $lostPet->update(['pet_name' => 'Firulais']);
        $pet = $lostPet->petable;

        $this->actingAs($this->admin())
            ->post(route('admin.pets.rename', $pet), [
                'name' => 'Bobby',
                'reason' => 'El dueño corrigió el nombre',
            ])
            ->assertRedirect(route('admin.pets.edit', $pet));

        $this->assertDatabaseHas('pets', ['id' => $pet->id, 'name' => 'Bobby']);
        $this->assertDatabaseHas('lost_pets', ['id' => $lostPet->id, 'pet_name' => 'Bobby']);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Pet::class,
            'subject_id' => $pet->id,
        ]);
    }
}
