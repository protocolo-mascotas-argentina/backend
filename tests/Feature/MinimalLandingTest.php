<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use App\View\Components\MobileApp\Showcase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HomeController::class)]
class MinimalLandingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_front_door_is_the_minimal_wall(): void
    {
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $seen = SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('home.minimal');
        $response->assertSee('id="mm-wall"', false);

        foreach ([$lost, $found, $seen] as $post) {
            $response->assertSee('data-mmn="'.$post->petable_id.'"', false);
        }
    }

    public function test_front_door_offers_the_phone_app_above_the_wall(): void
    {
        config(['services.mobile_app.url' => 'https://app.example.test']);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get('/');

        $response->assertSee('href="https://app.example.test/"', false);
        $response->assertSeeInOrder(['data-mobile-app-cta', 'id="mm-wall"'], false);
    }

    public function test_front_door_says_app_and_site_are_open_source_and_links_developers(): void
    {
        $response = $this->get('/');

        $response->assertSee('La app y el sitio son de código abierto');
        $response->assertSee('href="'.route('developers.index').'"', false);
        $response->assertSeeInOrder(['data-mobile-app-cta', 'data-open-source', 'id="casos"'], false);
    }

    public function test_hero_frames_every_app_screen_before_the_wall(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get('/');

        $response->assertSeeInOrder(['<h1', 'data-mobile-app-cta', 'data-mobile-app-showcase', 'id="mm-wall"'], false);

        foreach (range(1, Showcase::SCREEN_COUNT) as $number) {
            $response->assertSee("/img/mobile-app/screen-{$number}.webp", false);
            $response->assertSee('aria-label="Ver: '.Showcase::CAPTIONS[$number - 1].'"', false);
        }

        $response->assertSee('Abrir la app');
        $response->assertSee('href="#casos"', false);
        $response->assertSee('id="casos"', false);
        $response->assertDontSee('Usá la app para llevar los casos en tu bolsillo');
    }

    public function test_every_app_screen_exists_on_disk(): void
    {
        $this->assertCount(Showcase::SCREEN_COUNT, Showcase::CAPTIONS);

        foreach (range(1, Showcase::SCREEN_COUNT) as $number) {
            $this->assertFileExists(public_path("img/mobile-app/screen-{$number}.webp"));
        }
    }

    public function test_front_door_carries_nothing_else(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get('/');

        $response->assertDontSee('mobileMenuOpen', false);
        $response->assertDontSee('<footer', false);
        $response->assertDontSee('data-report-trigger', false);
        $response->assertDontSee('id="emergencyReportBtn"', false);
    }

    public function test_front_door_hides_inactive_posts(): void
    {
        $expired = LostPet::factory()->create(['status' => PostStatus::EXPIRED->value]);

        $this->get('/')->assertDontSee('data-mmn="'.$expired->petable_id.'"', false);
    }

    public function test_front_door_without_posts_still_renders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Todavía no hay publicaciones activas.')
            ->assertDontSee('id="mm-wall"', false);
    }

    public function test_full_landing_stays_at_inicio(): void
    {
        $this->get('/inicio')
            ->assertOk()
            ->assertViewIs('home.index')
            ->assertSee('mobileMenuOpen', false);
    }
}
