<?php

namespace Tests\Feature;

use App\Enums\DashboardPersona;
use App\Models\User;
use App\Services\Dashboard\DashboardMenu;
use App\Services\Dashboard\NewcomerPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NewcomerPanel::class)]
class DashboardNewcomerPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function newcomer(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email_verified_at' => now()], $attributes));
    }

    public function test_lost_and_found_reports_offer_both_species(): void
    {
        $routes = $this->actingAs($this->newcomer())->get(route('dashboard'))
            ->assertOk()
            ->viewData('reportRoutes');

        $this->assertSame(route('lost-dogs.create'), $routes['lost']['dog']);
        $this->assertSame(route('lost-cats.create'), $routes['lost']['cat']);
        $this->assertSame(route('found-dogs.create'), $routes['found']['dog']);
        $this->assertSame(route('found-cats.create'), $routes['found']['cat']);
        $this->assertSame(route('seen-pets.create'), $routes['seen']);
    }

    public function test_the_panel_asks_for_the_species_and_links_the_sighting_form_directly(): void
    {
        $this->actingAs($this->newcomer())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('¿Es un perro o un gato?')
            ->assertSee('Vi una mascota suelta')
            ->assertSee('href="'.route('seen-pets.create').'"', false)
            ->assertDontSee('href="'.route('lost-dogs.create').'"', false)
            ->assertDontSee('href="'.route('found-dogs.create').'"', false);
    }

    public function test_the_panel_only_shows_the_report_step(): void
    {
        $this->actingAs($this->newcomer())->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Primeros pasos')
            ->assertDontSee('Últimas publicaciones')
            ->assertDontSee('Búsquedas activas');
    }

    public function test_support_links_prefill_who_is_asking_and_what_they_are_reporting(): void
    {
        config(['biz.whatsapp_support_phone' => '11 0000-0000']);
        $user = $this->newcomer(['name' => 'Vecina Pérez']);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $links = $response->viewData('supportLinks');

        $this->assertSame(['default', 'lost', 'found'], array_keys($links));

        foreach ($links as $link) {
            $this->assertStringStartsWith('https://wa.me/5491100000000?text=', $link);
        }

        $default = rawurldecode($links['default']);
        $this->assertStringContainsString('Vecina Pérez', $default);
        $this->assertStringContainsString('usuario #'.$user->id, $default);
        $this->assertStringNotContainsString($user->email, $default);
        $this->assertStringNotContainsString('Quiero reportar', $default);

        $this->assertStringContainsString('perdí una mascota', rawurldecode($links['lost']));
        $this->assertStringContainsString('encontré una mascota', rawurldecode($links['found']));

        $response->assertSee('Pedir ayuda por WhatsApp');
    }

    public function test_support_help_is_hidden_without_a_configured_phone(): void
    {
        config(['biz.whatsapp_support_phone' => '']);

        $response = $this->actingAs($this->newcomer())->get(route('dashboard'))->assertOk();

        $this->assertNull($response->viewData('supportLinks'));
        $response->assertDontSee('Pedir ayuda por WhatsApp')->assertDontSee('wa.me', false);
    }

    public function test_the_sidebar_leaves_reporting_to_the_panel(): void
    {
        $sections = app(DashboardMenu::class)->for(DashboardPersona::Newcomer);
        $urls = collect($sections)->flatMap(fn (array $section): array => array_column($section['items'], 'url'));

        $this->assertNotContains('Empezar', array_column($sections, 'label'));
        $this->assertContains(route('dashboard'), $urls);

        foreach (['lost-dogs.create', 'lost-cats.create', 'found-dogs.create', 'found-cats.create', 'seen-pets.create'] as $route) {
            $this->assertNotContains(route($route), $urls);
        }
    }
}
