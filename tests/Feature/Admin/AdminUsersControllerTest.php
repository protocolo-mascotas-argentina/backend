<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminUsersController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\UserActivityController;
use App\Http\Controllers\Admin\UserBanController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(AdminUsersController::class)]
#[CoversClass(ImpersonationController::class)]
#[CoversClass(UserBanController::class)]
#[CoversClass(UserActivityController::class)]
class AdminUsersControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'view dashboard']);
        Permission::firstOrCreate(['name' => 'impersonate users']);
        Permission::firstOrCreate(['name' => 'track users']);
        Permission::firstOrCreate(['name' => 'ban users']);
        Permission::firstOrCreate(['name' => 'manage messages']);

        Role::firstOrCreate(['name' => 'root']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'moderator']);
        Role::firstOrCreate(['name' => 'support']);
    }

    public function test_admin_can_view_users_index(): void
    {
        $user = User::factory()->create(['username' => 'testadmin']);
        $user->givePermissionTo('view dashboard');

        $response = $this->actingAs($user)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertViewIs('admin.users.index');
    }

    public function test_search_filters_users_by_name(): void
    {
        $user = User::factory()->create(['username' => 'testadmin2']);
        $user->givePermissionTo('view dashboard');

        User::factory()->create(['name' => 'John UniqueTargetName', 'username' => 'johntarget']);
        User::factory()->create(['name' => 'Jane OtherName', 'username' => 'janeother']);

        $response = $this->actingAs($user)->get(route('admin.users.index', ['search' => 'UniqueTargetName']));

        $response->assertOk();
        $response->assertSee('John UniqueTargetName');
        $response->assertDontSee('Jane OtherName');
    }

    public function test_search_filters_users_by_email(): void
    {
        $user = User::factory()->create(['username' => 'testadmin3']);
        $user->givePermissionTo('view dashboard');

        User::factory()->create(['email' => 'unique-search@test.com', 'username' => 'uniquesearch']);
        User::factory()->create(['email' => 'other@test.com', 'username' => 'otherone']);

        $response = $this->actingAs($user)->get(route('admin.users.index', ['search' => 'unique-search@test']));

        $response->assertOk();
        $response->assertSee('unique-search@test.com');
        $response->assertDontSee('other@test.com');
    }

    public function test_search_filters_users_by_id(): void
    {
        $user = User::factory()->create(['username' => 'testadmin4']);
        $user->givePermissionTo('view dashboard');

        $targetUser = User::factory()->create(['username' => 'targetuser']);

        $response = $this->actingAs($user)->get(route('admin.users.index', ['search' => $targetUser->id]));

        $response->assertOk();
        $response->assertSee((string) $targetUser->id);
    }

    public function test_search_filters_users_by_username(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view dashboard');

        $targetUser = User::factory()->create(['username' => 'uniqueusername123']);
        User::factory()->create(['username' => 'otherusername456']);

        $response = $this->actingAs($user)->get(route('admin.users.index', ['search' => 'uniqueusername123']));

        $response->assertOk();
        $response->assertSee('uniqueusername123');
        $response->assertDontSee('otherusername456');
    }

    public function test_search_preserves_across_pagination(): void
    {
        $user = User::factory()->create(['username' => 'testadmin6']);
        $user->givePermissionTo('view dashboard');

        $response = $this->actingAs($user)->get(route('admin.users.index', ['search' => 'testsearch']));

        $response->assertOk();
        $response->assertViewHas('search', 'testsearch');
    }

    public function test_index_sorts_by_name_in_both_directions(): void
    {
        $admin = User::factory()->create(['username' => 'sortadmin']);
        $admin->givePermissionTo('view dashboard');

        User::factory()->create(['name' => 'Zsort Beta', 'username' => 'zsort-beta']);
        User::factory()->create(['name' => 'Zsort Alpha', 'username' => 'zsort-alpha']);

        $ascending = $this->actingAs($admin)->get(route('admin.users.index', [
            'search' => 'Zsort',
            'sort' => 'nombre',
            'dir' => 'asc',
        ]));

        $ascending->assertOk();
        $ascending->assertViewHas('sort', 'nombre');
        $ascending->assertViewHas('direction', 'asc');
        $ascending->assertSeeInOrder(['Zsort Alpha', 'Zsort Beta']);

        $descending = $this->actingAs($admin)->get(route('admin.users.index', [
            'search' => 'Zsort',
            'sort' => 'nombre',
            'dir' => 'desc',
        ]));

        $descending->assertOk();
        $descending->assertSeeInOrder(['Zsort Beta', 'Zsort Alpha']);
    }

    public function test_unknown_sort_key_falls_back_to_registration_date(): void
    {
        $admin = User::factory()->create(['username' => 'badsortadmin']);
        $admin->givePermissionTo('view dashboard');

        $response = $this->actingAs($admin)->get(route('admin.users.index', [
            'sort' => 'users.password; drop table users',
            'dir' => 'sideways',
        ]));

        $response->assertOk();
        $response->assertViewHas('sort', 'registrado');
        $response->assertViewHas('direction', 'desc');
    }

    public function test_explicit_sort_overrides_the_preset_ordering(): void
    {
        $admin = User::factory()->create(['username' => 'presetsortadmin']);
        $admin->givePermissionTo('view dashboard');

        User::factory()->create(['name' => 'Ysort Beta', 'username' => 'ysort-beta']);
        User::factory()->create(['name' => 'Ysort Alpha', 'username' => 'ysort-alpha']);

        $response = $this->actingAs($admin)->get(route('admin.users.index', [
            'preset' => 'recent',
            'search' => 'Ysort',
            'sort' => 'nombre',
            'dir' => 'asc',
        ]));

        $response->assertOk();
        $response->assertSeeInOrder(['Ysort Alpha', 'Ysort Beta']);
    }

    public function test_preset_keeps_its_own_ordering_when_no_sort_is_given(): void
    {
        $admin = User::factory()->create(['username' => 'presetonlyadmin']);
        $admin->givePermissionTo('view dashboard');

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['preset' => 'top-contributors']));

        $response->assertOk();
        $response->assertViewHas('sort', null);
    }

    public function test_per_page_accepts_allowed_values_and_rejects_others(): void
    {
        $admin = User::factory()->create(['username' => 'perpageadmin']);
        $admin->givePermissionTo('view dashboard');

        $allowed = $this->actingAs($admin)->get(route('admin.users.index', ['per_page' => 25]));

        $allowed->assertOk();
        $allowed->assertViewHas('perPage', 25);

        $rejected = $this->actingAs($admin)->get(route('admin.users.index', ['per_page' => 5000]));

        $rejected->assertOk();
        $rejected->assertViewHas('perPage', 50);
    }

    public function test_index_exposes_platform_stats(): void
    {
        $admin = User::factory()->create(['username' => 'statsadmin']);
        $admin->givePermissionTo('view dashboard');

        User::factory()->create(['username' => 'stats-banned', 'banned_at' => now()]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertViewHas('stats', function (array $stats): bool {
            return $stats['total'] > 0
                && $stats['banned'] > 0
                && array_key_exists('verified', $stats)
                && array_key_exists('recent', $stats);
        });
    }

    public function test_index_offers_the_moderation_actions_to_a_permitted_admin(): void
    {
        $admin = User::factory()->create(['username' => 'actionsadmin']);
        $admin->givePermissionTo(['view dashboard', 'track users', 'impersonate users', 'ban users']);

        $target = User::factory()->create(['name' => 'Wsort Target', 'username' => 'actions-target']);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'Wsort']));

        $response->assertOk();
        $response->assertSee(route('admin.users.activity', $target));
        $response->assertSee(route('admin.users.impersonate', $target));
        $response->assertSee('banTarget', false);
        $response->assertSee('Bloquear usuario');
    }

    public function test_index_offers_writing_as_the_team_only_with_manage_messages(): void
    {
        $admin = User::factory()->create(['username' => 'messagesadmin']);
        $admin->givePermissionTo(['view dashboard', 'manage messages']);

        $target = User::factory()->create(['name' => 'Usort Target', 'username' => 'messages-target']);

        $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'Usort']))
            ->assertOk()
            ->assertSee(route('admin.messages.start', $target));

        $viewer = User::factory()->create(['username' => 'nomessagesadmin']);
        $viewer->givePermissionTo('view dashboard');

        $this->actingAs($viewer)->get(route('admin.users.index', ['search' => 'Usort']))
            ->assertOk()
            ->assertDontSee(route('admin.messages.start', $target));
    }

    public function test_activity_offers_writing_as_the_team_but_not_to_yourself(): void
    {
        $admin = User::factory()->create(['username' => 'messagesadmin2']);
        $admin->givePermissionTo(['track users', 'manage messages']);

        $target = User::factory()->create(['username' => 'messages-target2']);

        $this->actingAs($admin)->get(route('admin.users.activity', $target))
            ->assertOk()
            ->assertSee(route('admin.messages.start', $target))
            ->assertSee('Escribirle como equipo');

        $this->actingAs($admin)->get(route('admin.users.activity', $admin))
            ->assertOk()
            ->assertDontSee(route('admin.messages.start', $admin));
    }

    public function test_index_shows_the_unban_action_for_a_banned_user(): void
    {
        $admin = User::factory()->create(['username' => 'unbanviewadmin']);
        $admin->givePermissionTo(['view dashboard', 'ban users']);

        User::factory()->create([
            'name' => 'Vsort Banned',
            'username' => 'unban-view-target',
            'banned_at' => now(),
            'ban_reason' => 'Spam reiterado',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'Vsort']));

        $response->assertOk();
        $response->assertSee('Desbloquear');
        $response->assertSee('Spam reiterado');
    }

    public function test_index_renders_inside_the_dashboard_panel_layout(): void
    {
        $admin = User::factory()->create(['username' => 'layoutadmin']);
        $admin->givePermissionTo('view dashboard');

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('dashboard-drawer');
    }

    public function test_activity_lists_the_posts_of_the_user(): void
    {
        $admin = User::factory()->create(['username' => 'activityadmin']);
        $admin->givePermissionTo('track users');

        $targetUser = User::factory()->create(['username' => 'activity-target']);

        $pet = Pet::factory()->create(['name' => 'Firulais Activity']);
        LostPet::factory()->create([
            'user_id' => $targetUser->id,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.activity', $targetUser));

        $response->assertOk();
        $response->assertSee('Firulais Activity');
        $response->assertSee(PostStatus::ACTIVE->label());
    }

    public function test_activity_renders_inside_the_dashboard_panel_layout(): void
    {
        $admin = User::factory()->create(['username' => 'layoutadmin2']);
        $admin->givePermissionTo('track users');

        $targetUser = User::factory()->create(['username' => 'layout-target']);

        $response = $this->actingAs($admin)->get(route('admin.users.activity', $targetUser));

        $response->assertOk();
        $response->assertSee('dashboard-drawer');
        $response->assertSee('Registro de actividad');
    }

    public function test_root_can_impersonate_regular_user(): void
    {
        $root = User::factory()->create(['username' => 'rootuser']);
        $root->assignRole('root');
        $root->givePermissionTo('impersonate users');

        $targetUser = User::factory()->create(['username' => 'regularuser1']);

        $response = $this->actingAs($root)->post(route('admin.users.impersonate', $targetUser));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('impersonate');
    }

    public function test_admin_can_impersonate_regular_user(): void
    {
        $admin = User::factory()->create(['username' => 'adminuser']);
        $admin->assignRole('admin');
        $admin->givePermissionTo('impersonate users');

        $targetUser = User::factory()->create(['username' => 'regularuser2']);

        $response = $this->actingAs($admin)->post(route('admin.users.impersonate', $targetUser));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('impersonate');
    }

    public function test_moderator_can_impersonate_regular_user(): void
    {
        $moderator = User::factory()->create(['username' => 'moderatoruser']);
        $moderator->assignRole('moderator');
        $moderator->givePermissionTo('impersonate users');

        $targetUser = User::factory()->create(['username' => 'regularuser3']);

        $response = $this->actingAs($moderator)->post(route('admin.users.impersonate', $targetUser));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('impersonate');
    }

    public function test_cannot_impersonate_self(): void
    {
        $user = User::factory()->create(['username' => 'selfuser']);
        $user->givePermissionTo('impersonate users');

        $response = $this->actingAs($user)->post(route('admin.users.impersonate', $user));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionMissing('impersonate');
    }

    public function test_cannot_impersonate_root_user(): void
    {
        $admin = User::factory()->create(['username' => 'adminuser2']);
        $admin->assignRole('admin');
        $admin->givePermissionTo('impersonate users');

        $root = User::factory()->create(['username' => 'rootuser2']);
        $root->assignRole('root');

        $response = $this->actingAs($admin)->post(route('admin.users.impersonate', $root));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionMissing('impersonate');
    }

    public function test_admin_cannot_impersonate_another_admin(): void
    {
        $admin = User::factory()->create(['username' => 'adminuser3']);
        $admin->assignRole('admin');
        $admin->givePermissionTo('impersonate users');

        $otherAdmin = User::factory()->create(['username' => 'adminuser4']);
        $otherAdmin->assignRole('admin');

        $response = $this->actingAs($admin)->post(route('admin.users.impersonate', $otherAdmin));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionMissing('impersonate');
    }

    public function test_moderator_cannot_impersonate_admin(): void
    {
        $moderator = User::factory()->create(['username' => 'moderatoruser2']);
        $moderator->assignRole('moderator');
        $moderator->givePermissionTo('impersonate users');

        $admin = User::factory()->create(['username' => 'adminuser5']);
        $admin->assignRole('admin');

        $response = $this->actingAs($moderator)->post(route('admin.users.impersonate', $admin));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionMissing('impersonate');
    }

    public function test_can_stop_impersonation(): void
    {
        $admin = User::factory()->create(['username' => 'adminuser6']);
        $admin->assignRole('admin');
        $admin->givePermissionTo('impersonate users');

        $targetUser = User::factory()->create(['username' => 'regularuser4']);

        $this->actingAs($admin)->post(route('admin.users.impersonate', $targetUser));

        $response = $this->actingAs($targetUser)
            ->withSession(['impersonate' => [
                'impersonator_id' => $admin->id,
                'impersonated_id' => $targetUser->id,
                'started_at' => now(),
            ]])
            ->post(route('admin.impersonate.stop'));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionMissing('impersonate');
    }

    public function test_user_with_track_users_permission_can_view_activity(): void
    {
        $admin = User::factory()->create(['username' => 'adminuser7']);
        $admin->givePermissionTo('track users');

        $targetUser = User::factory()->create(['username' => 'regularuser5']);

        $response = $this->actingAs($admin)->get(route('admin.users.activity', $targetUser));

        $response->assertOk();
        $response->assertViewIs('admin.users.activity');
        $response->assertViewHas('user');
        $response->assertViewHas('activities');
        $response->assertViewHas('formSubmissions');
        $response->assertViewHas('lostPets');
        $response->assertViewHas('foundPets');
        $response->assertViewHas('seenPets');
    }

    public function test_user_without_track_users_permission_cannot_view_activity(): void
    {
        $user = User::factory()->create(['username' => 'normaluser1']);

        $targetUser = User::factory()->create(['username' => 'regularuser6']);

        $response = $this->actingAs($user)->get(route('admin.users.activity', $targetUser));

        $response->assertForbidden();
    }

    public function test_activity_view_shows_user_posts(): void
    {
        $admin = User::factory()->create(['username' => 'adminuser8']);
        $admin->givePermissionTo('track users');

        $targetUser = User::factory()->create(['username' => 'regularuser7']);

        $response = $this->actingAs($admin)->get(route('admin.users.activity', $targetUser));

        $response->assertOk();
        $response->assertSee($targetUser->name);
        $response->assertSee($targetUser->email);
    }

    public function test_user_without_impersonate_permission_cannot_impersonate(): void
    {
        $user = User::factory()->create(['username' => 'normaluser2']);

        $targetUser = User::factory()->create(['username' => 'regularuser8']);

        $response = $this->actingAs($user)->post(route('admin.users.impersonate', $targetUser));

        $response->assertForbidden();
    }

    public function test_search_and_preset_work_together(): void
    {
        $user = User::factory()->create(['username' => 'testadmin7']);
        $user->givePermissionTo('view dashboard');

        $response = $this->actingAs($user)->get(route('admin.users.index', [
            'search' => 'test',
            'preset' => 'recent',
        ]));

        $response->assertOk();
        $response->assertViewHas('search', 'test');
        $response->assertViewHas('currentPreset', 'recent');
    }

    public function test_user_with_ban_users_permission_can_ban_another_user(): void
    {
        $admin = User::factory()->create(['username' => 'banadmin']);
        $admin->givePermissionTo('ban users');

        $targetUser = User::factory()->create(['username' => 'ban-target']);

        $response = $this->actingAs($admin)->patch(route('admin.users.ban.update', $targetUser), [
            'is_banned' => true,
            'ban_reason' => 'Publicación reiterada de contenido inapropiado.',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $targetUser->id,
            'ban_reason' => 'Publicación reiterada de contenido inapropiado.',
        ]);

        $this->assertNotNull($targetUser->fresh()->banned_at);
    }

    public function test_user_with_ban_users_permission_can_unban_a_user(): void
    {
        $admin = User::factory()->create(['username' => 'unbanadmin']);
        $admin->givePermissionTo('ban users');

        $targetUser = User::factory()->create([
            'username' => 'unban-target',
            'banned_at' => now()->subDay(),
            'ban_reason' => 'Motivo previo',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.users.ban.update', $targetUser), [
            'is_banned' => false,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $targetUser->id,
            'banned_at' => null,
            'ban_reason' => null,
        ]);
    }

    public function test_admin_cannot_ban_self(): void
    {
        $admin = User::factory()->create(['username' => 'self-ban-admin']);
        $admin->givePermissionTo('ban users');

        $response = $this->actingAs($admin)->patch(route('admin.users.ban.update', $admin), [
            'is_banned' => true,
            'ban_reason' => 'Intento de autoboqueo',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertNull($admin->fresh()->banned_at);
    }
}
