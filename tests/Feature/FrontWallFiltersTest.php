<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Http\Middleware\PlainWallForAgents;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Feed\PetWallFeed;
use App\Services\Feed\WallFilters;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HomeController::class)]
#[CoversClass(PetWallFeed::class)]
#[CoversClass(WallFilters::class)]
#[CoversClass(PlainWallForAgents::class)]
class FrontWallFiltersTest extends TestCase
{
    use DatabaseTransactions;

    /** Obelisco, Buenos Aires. */
    private const LAT = -34.60;

    private const LNG = -58.38;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['markdown-response.cache.enabled' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_recent_sightings_lead_the_wall_and_leave_it(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00', 'America/Argentina/Buenos_Aires'));

        $today = $this->seen(['seen_at' => now()]);
        $edge = $this->seen(['seen_at' => now()->subDays(3)->startOfDay()]);
        $old = $this->seen(['seen_at' => now()->subDays(4)]);
        $lost = $this->activeCase(LostPet::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Vistos en los últimos 3 días');
        $response->assertSeeInOrder([
            'data-recent-sightings',
            $this->tile($today),
            $this->tile($edge),
            'id="mm-wall"',
        ], false);

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, $this->tile($today)), 'a sighting in the strip is not repeated in the wall');
        $this->assertSame(1, substr_count($html, $this->tile($old)));
        $this->assertGreaterThan(strpos($html, 'id="mm-wall"'), strpos($html, $this->tile($old)), 'an older sighting stays in the wall');
        $this->assertGreaterThan(strpos($html, 'id="mm-wall"'), strpos($html, $this->tile($lost)));
    }

    public function test_strip_is_hidden_without_recent_sightings(): void
    {
        $this->seen(['seen_at' => now()->subDays(10)]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-recent-sightings', false)
            ->assertSee('data-wall-filters', false);
    }

    public function test_strip_skips_inactive_sightings(): void
    {
        $closed = $this->seen(['seen_at' => now(), 'status' => PostStatus::EXPIRED->value]);

        $this->get('/')->assertDontSee($this->tile($closed), false);
    }

    public function test_species_cookie_filters_by_the_pets_species(): void
    {
        $dog = $this->activeCase(LostPet::class, species: Species::DOG);
        $cat = $this->activeCase(FoundPet::class, species: Species::CAT);
        $recentCat = $this->seen(['seen_at' => now()], species: Species::CAT);
        $recentDog = $this->seen(['seen_at' => now()], species: Species::DOG);

        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => 'C']))->get('/');

        $response->assertSee($this->tile($cat), false);
        $response->assertSee($this->tile($recentCat), false);
        $response->assertDontSee($this->tile($dog), false);
        $response->assertDontSee($this->tile($recentDog), false);
    }

    public function test_species_any_is_not_a_filter_choice(): void
    {
        $filters = WallFilters::fromCookie(json_encode(['s' => Species::ANY->value]));

        $this->assertNull($filters->species);
        $this->assertFalse($filters->isFiltered());
    }

    public function test_nearby_cookie_keeps_only_cases_inside_the_radius(): void
    {
        $near = $this->activeCase(LostPet::class, lat: -34.62, lng: -58.40);
        $edge = $this->activeCase(LostPet::class, lat: -34.75, lng: -58.38);
        $far = $this->activeCase(LostPet::class, lat: -31.42, lng: -64.18);
        $nowhere = $this->activeCase(LostPet::class, lat: null, lng: null);

        $cookie = json_encode(['z' => 1, 'r' => 10, 'lat' => self::LAT, 'lng' => self::LNG]);
        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, $cookie)->get('/');

        $response->assertSee($this->tile($near), false);
        $response->assertDontSee($this->tile($edge), false);
        $response->assertDontSee($this->tile($far), false);
        $response->assertDontSee($this->tile($nowhere), false);

        $wider = json_encode(['z' => 1, 'r' => 25, 'lat' => self::LAT, 'lng' => self::LNG]);
        $this->withUnencryptedCookie(WallFilters::COOKIE, $wider)->get('/')
            ->assertSee($this->tile($edge), false)
            ->assertDontSee($this->tile($far), false);
    }

    public function test_nearby_matches_a_case_at_the_exact_same_point(): void
    {
        $here = $this->activeCase(LostPet::class, lat: self::LAT, lng: self::LNG);

        $cookie = json_encode(['z' => 1, 'r' => 5, 'lat' => self::LAT, 'lng' => self::LNG]);

        $this->withUnencryptedCookie(WallFilters::COOKIE, $cookie)->get('/')
            ->assertSee($this->tile($here), false);
    }

    public function test_empty_filtered_wall_says_so_and_offers_everything(): void
    {
        $this->activeCase(LostPet::class, lat: -31.42, lng: -64.18);

        $cookie = json_encode(['z' => 1, 'r' => 5, 'lat' => self::LAT, 'lng' => self::LNG]);

        $this->withUnencryptedCookie(WallFilters::COOKIE, $cookie)->get('/')
            ->assertOk()
            ->assertSee('No hay avisos activos cerca tuyo.')
            ->assertSee('Ver todos')
            ->assertSee('id="mm-wall"', false)
            ->assertSee('data-wall-filters', false)
            ->assertDontSee('Todavía no hay publicaciones activas.');
    }

    public function test_malformed_cookie_falls_back_to_the_full_wall(): void
    {
        $dog = $this->activeCase(LostPet::class, species: Species::DOG);
        $cat = $this->activeCase(LostPet::class, species: Species::CAT);

        foreach (['not json', '[]', '{"s":"X","z":1,"lat":"abc","lng":5,"r":7}', '{"z":1,"lat":120,"lng":-58}'] as $raw) {
            $this->withUnencryptedCookie(WallFilters::COOKIE, $raw)->get('/')
                ->assertOk()
                ->assertSee($this->tile($dog), false)
                ->assertSee($this->tile($cat), false);
        }
    }

    public function test_cookie_parsing_rounds_position_and_snaps_radius(): void
    {
        $filters = WallFilters::fromCookie(json_encode(['s' => 'D', 'z' => 1, 'r' => 7, 'lat' => -34.60371, 'lng' => -58.38159]));

        $this->assertSame(Species::DOG, $filters->species);
        $this->assertTrue($filters->nearby);
        $this->assertSame(WallFilters::DEFAULT_RADIUS_KM, $filters->radiusKm);
        $this->assertSame(-34.6, $filters->latitude);
        $this->assertSame(-58.38, $filters->longitude);

        $off = WallFilters::fromCookie(json_encode(['z' => 0, 'r' => 50, 'lat' => -34.6, 'lng' => -58.38]));

        $this->assertFalse($off->nearby);
        $this->assertNull($off->latitude);
        $this->assertSame(50, $off->radiusKm);
    }

    public function test_feed_keeps_filters_and_the_strip_out_while_paging(): void
    {
        $recent = $this->seen(['seen_at' => now()], species: Species::DOG);
        $dog = $this->activeCase(LostPet::class, species: Species::DOG);
        $cat = $this->activeCase(LostPet::class, species: Species::CAT);

        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => 'D']))
            ->withCredentials()
            ->getJson(route('home.feed', ['front' => 1]));

        $response->assertOk();
        $html = $response->json('html');
        $this->assertStringContainsString($this->tile($dog), $html);
        $this->assertStringNotContainsString($this->tile($cat), $html);
        $this->assertStringNotContainsString($this->tile($recent), $html, 'the strip sighting stays out of the wall');
        $this->assertStringContainsString($this->tile($recent), $response->json('sightings'));
    }

    public function test_feed_pages_carry_no_strip(): void
    {
        $this->seen(['seen_at' => now()]);
        $cursor = app(PetWallFeed::class)->encodeCursor(['lost' => ['ts' => now()->addDay()->getTimestamp(), 'id' => PHP_INT_MAX]]);

        $this->getJson(route('home.feed', ['front' => 1, 'cursor' => $cursor]))
            ->assertOk()
            ->assertJsonMissingPath('sightings');
    }

    public function test_feed_without_front_ignores_the_cookie(): void
    {
        $recent = $this->seen(['seen_at' => now()], species: Species::DOG);
        $cat = $this->activeCase(LostPet::class, species: Species::CAT);

        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => 'D']))
            ->withCredentials()
            ->getJson(route('home.feed'));

        $this->assertStringContainsString($this->tile($cat), $response->json('html'));
        $this->assertStringContainsString($this->tile($recent), $response->json('html'));
        $response->assertJsonMissingPath('sightings');
    }

    public function test_markdown_version_ignores_saved_filters(): void
    {
        $dog = $this->activeCase(LostPet::class, species: Species::DOG);

        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => 'C']))
            ->get('/', ['Accept' => 'text/markdown']);

        $response->assertOk();
        $this->assertStringStartsWith('text/markdown', (string) $response->headers->get('Content-Type'));
        $response->assertSee(route('pet.profile', $dog->petable_id), false);
    }

    public function test_full_landing_ignores_saved_filters(): void
    {
        $cat = $this->activeCase(LostPet::class, species: Species::CAT);

        $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => 'D']))
            ->get(route('home.full'))
            ->assertSee($this->tile($cat), false)
            ->assertDontSee('data-wall-filters', false);
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function activeCase(string $model, ?Species $species = null, ?float $lat = -34.60, ?float $lng = -58.38, array $attributes = []): Model
    {
        $pet = Pet::factory()->create(array_filter(['species' => $species?->value]));
        $location = Location::factory()->create(['lat' => $lat, 'lng' => $lng]);

        return $model::factory()->create($attributes + [
            'status' => PostStatus::ACTIVE->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'location_id' => $location->id,
        ]);
    }

    private function seen(array $attributes, ?Species $species = null): SeenPet
    {
        /** @var SeenPet */
        return $this->activeCase(SeenPet::class, species: $species, attributes: $attributes);
    }

    private function tile(Model $post): string
    {
        return 'data-mmn="'.$post->petable_id.'"';
    }
}
