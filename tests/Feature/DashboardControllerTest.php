<?php

namespace Tests\Feature;

use App\Enums\DashboardPersona;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(DashboardController::class)]
class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['root', 'admin', 'moderator', 'support'] as $role) {
            Role::create(['name' => $role]);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_without_posts_gets_the_newcomer_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertViewHas('persona', DashboardPersona::Newcomer);
    }

    public function test_user_with_an_active_lost_pet_gets_the_family_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        LostPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Family);
    }

    public function test_user_with_an_active_found_pet_gets_the_transit_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        FoundPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Transit);
    }

    public function test_expired_posts_do_not_promote_the_user_out_of_the_newcomer_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        LostPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::EXPIRED->value]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Newcomer);
    }

    public function test_moderator_gets_the_moderation_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('moderator');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Moderator);
    }

    public function test_root_gets_the_system_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('root');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Root);
    }

    public function test_root_can_preview_any_persona(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('root');

        $this->actingAs($user)
            ->get(route('dashboard', ['vista' => DashboardPersona::Transit->value]))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Transit);
    }

    public function test_unavailable_persona_request_falls_back_to_the_default(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard', ['vista' => DashboardPersona::Root->value]))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Newcomer);
    }

    public function test_moderator_with_a_lost_pet_can_switch_between_both_panels(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('moderator');
        LostPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Moderator);

        $this->actingAs($user)
            ->get(route('dashboard', ['vista' => DashboardPersona::Family->value]))
            ->assertOk()
            ->assertViewHas('persona', DashboardPersona::Family);
    }
}
