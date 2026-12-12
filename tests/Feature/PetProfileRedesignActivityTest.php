<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignActivityTest extends TestCase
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

    private function logActivity(Pet $pet, string $description, ?User $causer = null): void
    {
        activity()
            ->performedOn($pet)
            ->when($causer, fn ($log) => $log->causedBy($causer))
            ->log($description);
    }

    public function test_activity_log_is_hidden_from_guests(): void
    {
        $pet = $this->makeLostPet();
        $this->logActivity($pet, 'Publicación creada');

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertDontSee('Registro de actividad')
            ->assertDontSee('data-nav="Actividad"', false);
    }

    public function test_owner_sees_the_activity_log(): void
    {
        $owner = User::factory()->create(['username' => 'vecina_ana']);
        $pet = $this->makeLostPet($owner->id);
        $this->logActivity($pet, 'Publicación renovada', $owner);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Registro de actividad')
            ->assertSee('Publicación renovada')
            ->assertSee('vecina_ana');
    }

    public function test_admin_with_edit_pet_sees_the_activity_log(): void
    {
        $pet = $this->makeLostPet();
        $this->logActivity($pet, 'Ficha editada');

        Permission::findOrCreate('edit pet');
        $admin = User::factory()->create();
        $admin->givePermissionTo('edit pet');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Registro de actividad')
            ->assertSee('Ficha editada');
    }

    public function test_activity_without_causer_is_attributed_to_guest(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);
        $this->logActivity($pet, 'Avistaje reportado');

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Avistaje reportado')
            ->assertSee('Invitado');
    }
}
