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
class PetProfileRedesignToolsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $lostPetAttributes
     */
    private function makeLostPet(array $lostPetAttributes = [], ?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => $userId ?? User::factory()->create()->id,
        ], $lostPetAttributes));

        return $pet->refresh();
    }

    private function userWithPermission(string ...$permissions): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    public function test_guest_sees_no_management_card(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Gestioná tu publicación')
            ->assertDontSee('Zona de riesgo');
    }

    public function test_edit_pet_permission_exposes_edit_and_image_tools(): void
    {
        $pet = $this->makeLostPet();
        $admin = $this->userWithPermission('edit pet');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Editar ficha')
            ->assertSee('Rotar foto')
            ->assertSee('Marca de agua')
            ->assertSee(route('admin.pets.edit', $pet), false)
            ->assertSee(route('pets.rotate', $pet), false)
            ->assertSee(route('pets.watermark', $pet), false)
            ->assertSee(route('pet.pdf', $pet->id), false);
    }

    public function test_instagram_permission_exposes_instagram_tool(): void
    {
        $pet = $this->makeLostPet();
        $admin = $this->userWithPermission('instagram');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Instagram')
            ->assertSee(route('admin.pets.instagram-story', $pet), false);
    }

    public function test_system_permission_exposes_folleto_preview_and_huellar(): void
    {
        $pet = $this->makeLostPet();
        $admin = $this->userWithPermission('system');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Folleto (previa)')
            ->assertSee(route('pet.pdf.preview', $pet->id), false)
            ->assertSee('Huellar');
    }

    public function test_system_user_can_mark_unpaid_post_as_paid(): void
    {
        $pet = $this->makeLostPet([]);
        $admin = $this->userWithPermission('system');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Marcar como pagada');
    }

    public function test_waiver_tool_requires_permission_and_monthly_plan(): void
    {
        $pet = $this->makeLostPet([]);
        $granter = $this->userWithPermission('grant waiver');

        $this->actingAs($granter)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Otorgar bonificación');
    }

    public function test_manage_posts_permission_exposes_add_sighting_tool(): void
    {
        $pet = $this->makeLostPet();
        $admin = $this->userWithPermission('manage posts');

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Agregar avistamiento')
            ->assertSee(route('admin.pets.sightseeing.create', $pet), false);
    }

    public function test_owner_without_manage_posts_does_not_see_add_sighting_tool(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet([], $owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Agregar avistamiento');
    }

    public function test_owner_sees_danger_zone_with_desistir(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet([], $owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Gestioná tu publicación')
            ->assertSee('Zona de riesgo')
            ->assertSee('Desistir búsqueda');
    }

    public function test_owner_with_active_subscription_sees_cancel_option(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet([
        ], $owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Cancelar suscripción mensual')
            ->assertSee(route('subscription.cancel', $pet), false);
    }

    public function test_owner_without_subscription_does_not_see_cancel_option(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet([], $owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Cancelar suscripción mensual');
    }
}
