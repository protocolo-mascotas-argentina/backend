<?php

namespace Tests\Feature;

use App\Enums\DashboardPersona;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Covers the post-login landing now that the classic /admin panel is gone.
 */
#[CoversClass(RouteServiceProvider::class)]
class DashboardLandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['root', 'admin', 'moderator', 'support', 'volunteer'] as $role) {
            Role::create(['name' => $role]);
        }
    }

    protected function verifiedUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
        ]);
    }

    public function test_the_post_login_target_is_the_dashboard(): void
    {
        $this->assertSame('/panel', RouteServiceProvider::HOME);
    }

    public function test_logging_in_lands_on_the_dashboard(): void
    {
        $user = $this->verifiedUser();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_the_old_admin_url_permanently_redirects_to_the_dashboard(): void
    {
        $this->get('/admin')
            ->assertStatus(301)
            ->assertRedirect('/panel');
    }

    public function test_the_classic_panel_route_no_longer_exists(): void
    {
        $this->assertFalse(app('router')->has('admin.welcome'));
    }

    /**
     * @return array<string, array{0: ?string, 1: DashboardPersona}>
     */
    public static function roleLandingProvider(): array
    {
        return [
            'no role' => [null, DashboardPersona::Newcomer],
            'volunteer' => ['volunteer', DashboardPersona::Newcomer],
            'support' => ['support', DashboardPersona::Moderator],
            'moderator' => ['moderator', DashboardPersona::Moderator],
            'admin' => ['admin', DashboardPersona::Moderator],
            'root' => ['root', DashboardPersona::Root],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('roleLandingProvider')]
    public function test_each_role_lands_on_its_own_panel(?string $role, DashboardPersona $expected): void
    {
        $user = $this->verifiedUser();

        if ($role !== null) {
            $user->assignRole($role);
        }

        $this->actingAs($user)
            ->get(RouteServiceProvider::HOME)
            ->assertOk()
            ->assertViewHas('persona', $expected);
    }

    public function test_a_plain_user_with_a_lost_post_lands_on_the_family_panel(): void
    {
        $user = $this->verifiedUser();
        LostPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(RouteServiceProvider::HOME)
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Family);
    }

    public function test_a_plain_user_with_a_found_post_lands_on_the_transit_panel(): void
    {
        $user = $this->verifiedUser();
        FoundPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(RouteServiceProvider::HOME)
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Transit);
    }

    public function test_staff_with_their_own_lost_post_still_land_on_moderation(): void
    {
        $user = $this->verifiedUser();
        $user->assignRole('moderator');
        LostPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(RouteServiceProvider::HOME)
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Moderator);
    }

    public function test_a_guest_hitting_the_dashboard_is_sent_to_login(): void
    {
        $this->get(RouteServiceProvider::HOME)->assertRedirect(route('login'));
    }
}
