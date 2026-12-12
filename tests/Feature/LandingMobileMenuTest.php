<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversNothing;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversNothing]
class LandingMobileMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_login_in_the_navbar_and_auth_actions_in_the_pinned_footer(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $navbar = str($response->getContent())->before('id="mobile-menu"');
        $this->assertStringContainsString(url('/login'), $navbar);

        $footer = str($this->mobileMenu($response))->after('Sheet footer');
        $this->assertStringContainsString(url('/login'), $footer);
        $this->assertStringContainsString(url('/register'), $footer);
        $this->assertStringContainsString(route('how-it-works'), $footer);
    }

    public function test_mobile_menu_leads_with_report_actions_and_drops_secondary_links(): void
    {
        $menu = $this->mobileMenu($this->get(route('home.full')));

        foreach (['lost-dogs.create', 'lost-cats.create', 'found-dogs.create', 'found-cats.create', 'quick-sighting.create', 'maps', 'search-pets.index', 'quick-sightseeings.index', 'blog.index', 'poster-studio.index', 'credential.landing'] as $name) {
            $this->assertStringContainsString('href="'.route($name).'"', $menu, $name);
        }

        foreach (['autogestion', 'gatherings.index', 'local-network.index', 'testimonials.index', 'press', 'submissions.index'] as $name) {
            $this->assertStringNotContainsString('href="'.route($name).'"', $menu, $name);
        }

        $this->assertStringNotContainsString(route('admin.dashboard'), $menu);
        $this->assertTrue(str($menu)->before('Perdí mi mascota')->contains('landing-mmn-mobile-search-form'));
    }

    public function test_authenticated_users_get_a_collapsed_account_block(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        $menu = $this->mobileMenu($this->actingAs($user)->get(route('home.full')));

        $this->assertStringContainsString('Ada Lovelace', $menu);
        $this->assertStringContainsString('href="'.route('dashboard').'"', $menu);
        $this->assertStringContainsString('href="'.route('notifications.index').'"', $menu);
        $this->assertStringContainsString('href="'.route('profile.edit').'"', $menu);
        $this->assertStringContainsString('Cerrar Sesión', $menu);
        $this->assertStringNotContainsString('#password', $menu);
        $this->assertStringNotContainsString('#username', $menu);
        $this->assertStringNotContainsString(url('/register'), $menu);
    }

    public function test_admin_panel_link_requires_the_view_dashboard_permission(): void
    {
        Permission::create(['name' => 'view dashboard']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('view dashboard');

        $response = $this->actingAs($admin)->get(route('home.full'));

        $this->assertStringContainsString(route('admin.dashboard'), $this->mobileMenu($response));
        $this->assertStringContainsString('Panel Admin', str($response->getContent())->before('id="mobile-menu"'));
    }

    public function test_desktop_account_menu_has_one_account_link_and_one_admin_link(): void
    {
        Permission::create(['name' => 'view dashboard']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('view dashboard');

        $navbar = str($this->actingAs($admin)->get(route('home.full'))->getContent())->before('id="mobile-menu"')->toString();

        $this->assertStringContainsString('Mi panel', $navbar);
        $this->assertStringContainsString('Mi cuenta', $navbar);
        $this->assertStringNotContainsString('#username', $navbar);
        $this->assertStringNotContainsString('#password', $navbar);
        $this->assertStringNotContainsString('Panel Administrativo', $navbar);
        $this->assertSame(1, substr_count($navbar, 'href="'.route('admin.dashboard').'"'));
    }

    private function mobileMenu(TestResponse $response): string
    {
        $response->assertOk();

        return str($response->getContent())->after('id="mobile-menu"')->before('</template>')->toString();
    }
}
