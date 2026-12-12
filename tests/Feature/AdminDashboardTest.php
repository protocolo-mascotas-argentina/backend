<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(DashboardController::class)]
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_daisyui_section_cards_for_user_with_role(): void
    {
        $role = Role::create(['name' => 'colaborador']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewIs('admin.dashboard.index');
        $response->assertSee('dui-card', false);
        $response->assertSee('dui-btn dui-btn-primary', false);
        $response->assertSee(route('admin.pets.index'), false);
        $response->assertDontSee('Pendiente de Aprobación');
    }

    public function test_dashboard_shows_pending_role_empty_state_without_role(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Pendiente de Aprobación');
        $response->assertSee('dui-card mx-auto max-w-lg bg-base-200', false);
    }
}
