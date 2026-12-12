<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminPetsController;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminPetsController::class)]
class AdminPetsEditNullFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'edit pet']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('edit pet');

        return $admin;
    }

    public function test_edit_page_renders_with_null_date_of_birth(): void
    {
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['date_of_birth' => null]);

        $this->actingAs($this->admin())
            ->get(route('admin.pets.edit', $lostPet->petable))
            ->assertOk()
            ->assertSee('Editar Mascota');
    }
}
