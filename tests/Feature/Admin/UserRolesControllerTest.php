<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\UserRolesController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(UserRolesController::class)]
class UserRolesControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'root']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'moderator']);
        Role::firstOrCreate(['name' => 'support']);
        Role::firstOrCreate(['name' => 'volunteer']);
    }

    private function root(): User
    {
        $root = User::factory()->create();
        $root->assignRole('root');

        return $root;
    }

    public function test_root_sees_the_user_detail_screen(): void
    {
        $target = User::factory()->create(['name' => 'Ana Objetivo']);
        $target->assignRole('moderator');

        $response = $this->actingAs($this->root())->get(route('admin.users.show', $target));

        $response->assertOk();
        $response->assertViewIs('admin.users.show');
        $response->assertSee('Ana Objetivo');
        $response->assertSee('moderator');
    }

    public function test_the_form_never_offers_the_root_role(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAs($this->root())->get(route('admin.users.show', $target));

        $response->assertOk();
        $response->assertDontSee('value="root"', false);
    }

    public function test_root_assigns_roles_to_a_user(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAs($this->root())
            ->put(route('admin.users.roles.update', $target), ['roles' => ['admin', 'support']]);

        $response->assertRedirect(route('admin.users.show', $target));
        $response->assertSessionHas('success');

        $this->assertEqualsCanonicalizing(['admin', 'support'], $target->fresh()->getRoleNames()->all());
    }

    public function test_removing_every_role_leaves_the_user_without_roles(): void
    {
        $target = User::factory()->create();
        $target->assignRole('moderator');

        $response = $this->actingAs($this->root())
            ->put(route('admin.users.roles.update', $target), []);

        $response->assertRedirect(route('admin.users.show', $target));
        $this->assertSame([], $target->fresh()->getRoleNames()->all());
    }

    public function test_role_changes_are_recorded_in_the_activity_log(): void
    {
        $root = $this->root();
        $target = User::factory()->create();
        $target->assignRole('support');

        $this->actingAs($root)
            ->put(route('admin.users.roles.update', $target), ['roles' => ['moderator']]);

        $this->assertDatabaseHas('activity_log', [
            'description' => 'Roles de usuario actualizados',
            'causer_id' => $root->id,
            'subject_id' => $target->id,
            'subject_type' => User::class,
        ]);
    }

    public function test_root_role_cannot_be_granted_through_the_form(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAs($this->root())
            ->put(route('admin.users.roles.update', $target), ['roles' => ['root']]);

        $response->assertSessionHasErrors('roles.0');
        $this->assertFalse($target->fresh()->hasRole('root'));
    }

    public function test_an_unknown_role_is_rejected(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAs($this->root())
            ->put(route('admin.users.roles.update', $target), ['roles' => ['wizard']]);

        $response->assertSessionHasErrors('roles.0');
        $this->assertSame([], $target->fresh()->getRoleNames()->all());
    }

    public function test_the_roles_of_a_root_user_cannot_be_changed(): void
    {
        $target = User::factory()->create();
        $target->assignRole('root');

        $response = $this->actingAs($this->root())
            ->put(route('admin.users.roles.update', $target), ['roles' => ['support']]);

        $response->assertSessionHas('error');
        $this->assertEqualsCanonicalizing(['root'], $target->fresh()->getRoleNames()->all());
    }

    public function test_a_non_root_admin_cannot_reach_the_screen(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $target = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.users.show', $target))->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.users.roles.update', $target), ['roles' => ['support']])
            ->assertForbidden();

        $this->assertSame([], $target->fresh()->getRoleNames()->all());
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $target = User::factory()->create();

        $this->get(route('admin.users.show', $target))->assertRedirect(route('login'));
    }
}
