<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class LandingDaisyUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_chrome_uses_daisyui_components_for_guests(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('dui-navbar', false);
        $response->assertSee('dui-menu dui-menu-horizontal', false);
        $response->assertSee('dui-footer dui-footer-center', false);
        $response->assertSee('dui-card', false);
        $response->assertSee('dui-btn dui-btn-primary', false);
        $response->assertSee('bg-base-200', false);
    }

    public function test_secondary_links_move_into_the_overflow_dropdown(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('dui-dropdown dui-dropdown-end', false);
        $response->assertSee('dui-dropdown-content', false);
        $response->assertSee('Más');
        $response->assertSee(route('gatherings.index'), false);
        $response->assertSee(route('how-it-works'), false);
    }

    public function test_footer_is_grouped_into_titled_columns(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('dui-footer-title', false);
        $response->assertSee('Explorar');
        $response->assertSee('Comunidad');
        $response->assertSee('Legal');
        $response->assertSee('Sumate');
    }

    public function test_landing_keeps_guest_auth_actions(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('Registrarme');
        $response->assertSee('Ingresar');
        $response->assertSee(url('/register'), false);
    }

    public function test_landing_renders_user_dropdown_for_authenticated_users(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        $response = $this->actingAs($user)->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('data-header-avatar', false);
        $response->assertSee(e($user->avatarUrl()), false);
        $response->assertSee('Cerrar Sesión');
        $response->assertSee(route('browsing.history'), false);
        $response->assertDontSee('Registrarme');
    }

    public function test_landing_footer_links_are_intact(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        foreach (['terms', 'privacy', 'blog.index', 'maps', 'search-pets.index', 'local-network.index', 'testimonials.index', 'how-it-works', 'phone-reports.create'] as $name) {
            $response->assertSee(route($name), false);
        }
    }
}
