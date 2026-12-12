<?php

namespace Tests\Feature;

use App\Http\Controllers\DevelopersController;
use App\Services\Sitemap\SitemapBuilder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DevelopersController::class)]
class DevelopersAgentsPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_developers_landing_points_to_the_agents_guide(): void
    {
        $this->get(route('developers.index'))
            ->assertOk()
            ->assertSee('Agentes de IA')
            ->assertSee(route('developers.agents'), false);
    }

    public function test_the_guide_explains_mcp_and_the_api_and_stays_indexable(): void
    {
        config(['biz.agent_search.enabled' => false]);

        $this->get(route('developers.agents'))
            ->assertOk()
            ->assertSee(url('/mcp'))
            ->assertSee('search_pets')
            ->assertSee(url('/api/v1/openapi.json'), false)
            ->assertSee(url('/llms.txt'), false)
            ->assertDontSee('find_matching_pets')
            ->assertDontSee('noindex', false);
    }

    public function test_the_guide_shows_scored_search_with_a_working_example_while_on(): void
    {
        config(['biz.agent_search.enabled' => true]);

        $response = $this->get(route('developers.agents'))
            ->assertOk()
            ->assertSee('find_matching_pets')
            ->assertSee('GET|POST /api/v1/pets/match')
            ->assertSee('dark_brown');

        preg_match('~href="([^"]*/api/v1/pets/match\?[^"]+)"~', $response->getContent(), $link);

        $this->getJson(html_entity_decode($link[1]))->assertOk()->assertJsonStructure(['results']);
    }

    public function test_public_pages_announce_llms_txt_and_the_openapi_document(): void
    {
        $this->get(route('developers.agents'))
            ->assertSee('<link rel="alternate" type="text/markdown" href="'.url('/llms.txt').'"', false)
            ->assertSee('<link rel="service-desc" type="application/openapi+json" href="'.url('/api/v1/openapi.json').'"', false);
    }

    public function test_public_pages_tell_agents_to_use_the_api_instead_of_scraping(): void
    {
        config(['biz.agent_search.enabled' => false]);

        $this->get(route('how-it-works'))
            ->assertOk()
            ->assertSee('<script type="text/llms.txt">', false)
            ->assertSee('Do not scrape these pages')
            ->assertSee(url('/mcp'))
            ->assertDontSee(url('/api/v1/pets/match'))
            ->assertSee(route('developers.agents'), false);

        config(['biz.agent_search.enabled' => true]);

        $this->get(route('how-it-works'))->assertSee(url('/api/v1/pets/match'))->assertSee('MEIDAM-AR document');
        $this->get(route('developers.agents'))->assertSee('meidam_document');
    }

    public function test_agent_files_link_to_the_configured_app_url_not_the_request_host(): void
    {
        config(['app.url' => 'https://mascotas.example.org/']);

        foreach (['/robots.txt', '/llms.txt'] as $path) {
            $response = $this->get('http://www.mascotas.example.org'.$path);

            $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
            $this->assertStringContainsString('https://mascotas.example.org/api/v1/', $response->getContent(), $path);
            $this->assertStringNotContainsString('www.', $response->getContent(), "{$path} names www, which redirects: POST bodies get lost.");
            $this->assertStringNotContainsString('misionmascota.org', $response->getContent(), "{$path} names a fixed host.");
        }

        $this->get('/robots.txt')->assertSee("Sitemap: https://mascotas.example.org/sitemap.xml\n", false);
    }

    public function test_robots_txt_keeps_blocking_training_crawlers_line_by_line(): void
    {
        $robots = $this->get('/robots.txt')->getContent();

        $this->assertStringContainsString("User-agent: GPTBot\nDisallow: /\n", $robots);
        $this->assertStringContainsString("User-agent: *\nDisallow: /admin/\n", $robots);
    }

    public function test_openapi_names_no_fixed_host(): void
    {
        $spec = (string) file_get_contents(public_path('api/v1/openapi.json'));

        $this->assertSame('/api/v1', json_decode($spec, true, flags: JSON_THROW_ON_ERROR)['servers'][0]['url']);
        $this->assertStringNotContainsString('www.misionmascota.org', $spec);
    }

    public function test_llms_txt_is_also_served_from_well_known_and_the_guide_is_in_the_sitemap(): void
    {
        $this->assertSame($this->get('/llms.txt')->getContent(), $this->get('/.well-known/llms.txt')->assertOk()->getContent());
        $this->assertContains('desarrolladores/agentes', collect(app(SitemapBuilder::class)->publicStaticRoutes())->map(fn ($route) => is_string($route) ? $route : $route->uri())->all());
    }
}
