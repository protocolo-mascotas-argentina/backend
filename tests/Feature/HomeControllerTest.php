<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Feed\PetWallFeed;
use App\Utils\Enums\PostStatus;
use App\View\Components\PetWallTile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HomeController::class)]
class HomeControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_home_renders_the_photo_wall_for_guests(): void
    {
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertViewIs('home.index');
        $response->assertSee('id="mm-wall"', false);
        $response->assertSee('data-mmn="'.$lost->petable_id.'"', false);
        $response->assertSee(route('pet.profile', $lost->petable_id), false);
    }

    public function test_wall_mixes_lost_found_and_seen_posts(): void
    {
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $seen = SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('data-kind="lost"', false);
        $response->assertSee('data-kind="found"', false);
        $response->assertSee('data-kind="seen"', false);
        $response->assertSee('data-kind-label="Se busca"', false);
        $response->assertSee('data-kind-label="En tránsito"', false);
        $response->assertSee('data-kind-label="Avistada"', false);
        $response->assertSee('data-date-caption="Retenida y en tránsito desde"', false);

        foreach ([$lost, $found, $seen] as $post) {
            $response->assertSee('data-mmn="'.$post->petable_id.'"', false);
        }
    }

    public function test_wall_hides_posts_that_are_not_active(): void
    {
        $expired = LostPet::factory()->create(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('home.full'));

        $response->assertDontSee('data-mmn="'.$expired->petable_id.'"', false);
    }

    public function test_each_tile_carries_the_quick_view_basics(): void
    {
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        foreach (['data-gender=', 'data-area=', 'data-date=', 'data-date-caption=', 'data-thumb=', 'data-url='] as $attribute) {
            $this->assertStringContainsString($attribute, $content);
        }

        $response->assertSee(e($lost->location->friendly_area), false);
    }

    public function test_bio_header_explains_where_the_visitor_landed(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertSee('<h1', false);
        $response->assertSee('Misión Mascota');
        $response->assertSee('Red de ayuda a mascotas perdidas');
        $response->assertSee('Tocá una foto para ver los datos del caso.');
        $response->assertSee(route('search-pets.index'), false);
        $response->assertSee(route('how-it-works'), false);
    }

    public function test_landing_does_not_show_the_idm_banner(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertDontSee('mm-idm-promo-title', false);
        $response->assertDontSee('El DNI extraoficial de tu perro o gato');
        $response->assertDontSee('Publicidad');
    }

    public function test_landing_drops_the_distractions_around_the_wall(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertDontSee('mm-comparador-title', false);
        $response->assertDontSee('Revisá posibles coincidencias entre casos');
        $response->assertDontSee('free_posting_notice_dismissed', false);
        $response->assertDontSee('id="emergencyReportBtn"', false);
        $response->assertDontSee('Nota en');
        $response->assertDontSee('Entrevista en');
        $this->assertStringContainsString(route('press'), str($response->getContent())->after('<footer')->toString());
    }

    public function test_landing_leads_to_the_phone_app(): void
    {
        config(['services.mobile_app.url' => 'https://app.example.test']);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertSee('data-mobile-app-cta', false);
        $response->assertSee('Usá la app para llevar los casos en tu bolsillo');
        $response->assertSee('href="https://app.example.test/"', false);
        $response->assertSeeInOrder(['<h1', 'data-mobile-app-cta', 'id="mm-wall"'], false);
    }

    public function test_landing_does_not_offer_the_photo_lookup_even_when_photo_similarity_is_enabled(): void
    {
        config(['biz.photo_similarity.enabled' => true]);

        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertDontSee('Buscá similares subiendo fotos de tu mascota');
        $response->assertDontSee('href="'.route('photo-lookup.create').'"', false);
    }

    public function test_landing_does_not_link_to_the_matching_showcase(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertDontSee('¿Cómo buscamos? Mirá un caso real');
    }

    public function test_landing_hides_the_photo_lookup_when_photo_similarity_is_disabled(): void
    {
        config(['biz.photo_similarity.enabled' => false]);

        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertDontSee('Buscá similares subiendo fotos de tu mascota');
        $response->assertDontSee('href="'.route('photo-lookup.create').'"', false);
    }

    public function test_bio_header_counts_the_active_posts_per_kind(): void
    {
        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);

        LostPet::factory()->count(3)->create(['status' => PostStatus::ACTIVE->value]);
        FoundPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $this->assertSame(
            ['lost' => 3, 'found' => 2, 'seen' => 1, 'total' => 6],
            app(PetWallFeed::class)->activeCounts(),
        );

        $response->assertSeeInOrder(['3', 'buscadas', '2', 'en tránsito', '1', 'avistadas'], false);
        $response->assertSee(route('listing.lost.index'), false);
        $response->assertSee(route('listing.found.index'), false);
        $response->assertSee(route('listing.seen.index'), false);
    }

    public function test_bio_header_shows_even_without_active_posts(): void
    {
        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('Misión Mascota');
        $response->assertSee('Todavía no hay publicaciones activas');
    }

    public function test_quick_view_offers_several_ways_out(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        // Backdrop, Esc, the corner X, the mobile grab bar, a plain Cerrar button and a swipe.
        $this->assertStringContainsString('@click="close()"', $content);
        $this->assertStringContainsString('@keydown.escape.window="close()"', $content);
        $this->assertStringContainsString('aria-label="Cerrar vista rápida"', $content);
        $this->assertStringContainsString('@touchstart.passive="dragStart($event)"', $content);
        $this->assertStringContainsString('@keydown.tab="trapTab($event)"', $content);
        $response->assertSee('Cerrar');
        $response->assertSee('Tocá fuera de la tarjeta, deslizá hacia abajo o presioná Esc para volver al muro.');
    }

    public function test_quick_view_never_shows_the_previous_photo(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        // The frame stays blank until the new image loads, so no stale pet is left on screen.
        $this->assertStringContainsString('x-on:load="photoLoaded = true"', $content);
        $this->assertStringContainsString('x-on:error="photoLoaded = true"', $content);
        $this->assertStringContainsString("photoLoaded ? 'opacity-100 transition-opacity duration-200' : 'opacity-0'", $content);
        $this->assertStringContainsString('this.photoLoaded = false;', $content);
    }

    public function test_quick_view_reuses_the_optimized_thumbnail(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        $this->assertStringContainsString(':src="current.thumb"', $content);
        $this->assertStringNotContainsString('current.photo', $content);
        $this->assertStringNotContainsString('data-photo=', $content);
    }

    public function test_closing_the_quick_view_does_not_wait_for_a_history_event(): void
    {
        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        // dismiss() runs before history.back(), so one tap always closes.
        $this->assertMatchesRegularExpression(
            '/this\.dismiss\(\);\s*\n\s*if \(hadPushedState\) \{\s*\n\s*this\.skipNextPop = true;\s*\n\s*history\.back\(\);/',
            $content,
        );
        $this->assertStringContainsString('if (this.skipNextPop)', $content);
        $this->assertStringContainsString('if (Date.now() < this.ignoreClicksUntil) return;', $content);
    }

    public function test_wall_images_are_light(): void
    {
        $post = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        // No photo on this post: an inline SVG, not the 37KB paw PNG nor a full upload.
        $this->assertStringContainsString('data:image/svg+xml', $content);
        $this->assertStringNotContainsString('site/icons/perro.png', $content);
        $this->assertStringNotContainsString('optimized.jpg', $content);
        $this->assertStringContainsString('width="300"', $content);
        $this->assertStringContainsString('loading="lazy"', $content);

        $this->assertSame(
            PetWallTile::PLACEHOLDER,
            (new PetWallTile($post))->thumbnail(),
        );
    }

    public function test_wall_component_is_initialised_exactly_once(): void
    {
        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        // Alpine runs init() itself; an extra x-init="init()" bound every listener
        // twice, which pushed two history entries per open and broke closing.
        $this->assertStringContainsString('x-data="petWall(', $content);
        $this->assertStringNotContainsString('x-init="init()"', $content);
        $this->assertStringContainsString('if (this.booted) return;', $content);
    }

    public function test_quick_view_panel_scrolls_so_its_actions_stay_reachable(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('max-h-[92vh]', false);
        $response->assertSee('overflow-y-auto overscroll-contain', false);
    }

    public function test_wall_opens_with_a_publish_your_case_tile(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('Publicar tu caso');
        $response->assertSee('data-report-trigger', false);
        $response->assertSeeInOrder(['id="mm-wall"', 'data-report-trigger', 'class="mm-tile'], false);
    }

    public function test_publish_tile_reuses_the_sticky_report_flow(): void
    {
        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        $this->assertStringContainsString("document.querySelectorAll('[data-report-trigger]')", $content);
        $response->assertSee(route('lost-dogs.create'), false);
        $response->assertSee(route('found-dogs.create'), false);
        $response->assertSee(route('quick-sighting.create'), false);
    }

    public function test_publish_tile_is_offered_when_the_wall_is_empty(): void
    {
        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('Todavía no hay publicaciones activas');
        $response->assertSee('Publicar tu caso');
        $response->assertSee('data-report-trigger', false);
    }

    public function test_home_keeps_the_report_flow_without_the_sticky_bar(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertStatus(200);
        $response->assertDontSee('id="emergencyReportBtn"', false);
        $response->assertSee('id="reportModal"', false);
        $response->assertSee(route('lost-dogs.create'), false);
        $response->assertSee(route('found-dogs.create'), false);
        $response->assertSee(route('quick-sighting.create'), false);
    }

    public function test_home_shows_an_empty_state_without_active_posts(): void
    {
        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('Todavía no hay publicaciones activas');
        $response->assertViewHas('nextCursor', null);
    }

    public function test_home_exposes_an_encoded_cursor_when_more_posts_exist(): void
    {
        LostPet::factory()->count(PetWallFeed::PER_PAGE + 1)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $nextCursor = $response->viewData('nextCursor');
        $this->assertIsString($nextCursor);

        $decoded = app(PetWallFeed::class)->decodeCursor($nextCursor);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('lost', $decoded);
    }

    public function test_wall_offers_a_load_more_button_when_more_posts_exist(): void
    {
        LostPet::factory()->count(PetWallFeed::PER_PAGE + 1)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertSee('Cargar más publicaciones');
        $response->assertSee('x-show="!done && !loading"', false);
    }

    public function test_load_more_button_is_absent_without_active_posts(): void
    {
        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('home.full'));

        $response->assertDontSee('Cargar más publicaciones');
    }

    public function test_feed_endpoint_is_public_and_returns_the_next_chunk(): void
    {
        LostPet::factory()->count(PetWallFeed::PER_PAGE + 3)->create(['status' => PostStatus::ACTIVE->value]);

        $first = $this->get(route('home.full'));
        $cursor = $first->viewData('nextCursor');

        $response = $this->getJson(route('home.feed', ['cursor' => $cursor]));

        $response->assertStatus(200);
        $response->assertJsonStructure(['html', 'cursor', 'done']);
        $this->assertStringContainsString('mm-tile', $response->json('html'));
    }

    public function test_feed_endpoint_does_not_repeat_posts_already_on_the_wall(): void
    {
        LostPet::factory()->count(PetWallFeed::PER_PAGE + 3)->create(['status' => PostStatus::ACTIVE->value]);

        $first = $this->get(route('home.full'));
        $firstIds = $this->extractMmns($first->getContent());

        $second = $this->getJson(route('home.feed', ['cursor' => $first->viewData('nextCursor')]));
        $secondIds = $this->extractMmns($second->json('html'));

        $this->assertNotEmpty($secondIds);
        $this->assertEmpty(array_intersect($firstIds, $secondIds));
    }

    public function test_feed_endpoint_tolerates_a_broken_cursor(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $fresh = $this->getJson(route('home.feed'));
        $response = $this->getJson(route('home.feed', ['cursor' => 'not-a-cursor']));

        $response->assertStatus(200);
        $response->assertJsonStructure(['html', 'cursor', 'done']);
        $this->assertNotEmpty($this->extractMmns($response->json('html')));
        $this->assertSame($this->extractMmns($fresh->json('html')), $this->extractMmns($response->json('html')));
    }

    public function test_header_keeps_the_tools_that_used_to_live_on_the_old_home(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertSee(route('autogestion'), false);
        $response->assertSee(route('poster-studio.index'), false);
        $response->assertSee(route('maps'), false);
        $response->assertSee(route('local-network.index'), false);
    }

    public function test_home_markup_opens_with_the_doctype(): void
    {
        $response = $this->get(route('home.full'));

        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($response->getContent()));
    }

    /**
     * @return array<int, string>
     */
    private function extractMmns(string $html): array
    {
        preg_match_all('/data-mmn="(\d+)"/', $html, $matches);

        return $matches[1];
    }
}
