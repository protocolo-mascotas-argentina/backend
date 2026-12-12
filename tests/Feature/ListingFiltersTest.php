<?php

namespace Tests\Feature;

use App\Http\Controllers\ListingFoundController;
use App\Http\Controllers\ListingLostController;
use App\Http\Controllers\ListingSeenController;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Feed\WallFilters;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(ListingLostController::class)]
#[CoversClass(ListingFoundController::class)]
#[CoversClass(ListingSeenController::class)]
#[CoversClass(WallFilters::class)]
class ListingFiltersTest extends TestCase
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

        foreach ([LostPet::class, FoundPet::class, SeenPet::class] as $model) {
            $model::query()->update(['status' => PostStatus::EXPIRED->value]);
        }
    }

    /**
     * @return array<string, array{class-string<Model>, string, string}>
     */
    public static function listings(): array
    {
        return [
            'perdidos' => [LostPet::class, 'listing.lost.index', 'api.listing.lost.fetch'],
            'encontrados' => [FoundPet::class, 'listing.found.index', 'api.listing.found.fetch'],
            'avistados' => [SeenPet::class, 'listing.seen.index', 'api.listing.seen.fetch'],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_page_shows_the_wall_filters_with_the_saved_choice(string $model, string $page, string $endpoint): void
    {
        $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => 'C']))
            ->get(route($page))
            ->assertOk()
            ->assertSee('data-wall-filters', false)
            ->assertSee('Sólo mi zona')
            ->assertDontSee('id="pet_species"', false)
            ->assertSee('\u0022species\u0022:\u0022C\u0022', false);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_without_filters_lists_every_species(string $model, string $page, string $endpoint): void
    {
        $dog = $this->activeCase($model, species: Species::DOG);
        $cat = $this->activeCase($model, species: Species::CAT);

        $this->assertEqualsCanonicalizing([$dog->id, $cat->id], $this->fetch($endpoint)->json('pets.*.post_id'));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_species_follows_the_pet_not_the_legacy_post_column(string $model, string $page, string $endpoint): void
    {
        $dog = $this->activeCase($model, species: Species::DOG, attributes: ['species' => 'cat']);
        $this->activeCase($model, species: Species::CAT, attributes: ['species' => 'dog']);

        $response = $this->fetch($endpoint, ['s' => Species::DOG->value]);

        $this->assertSame([$dog->id], $response->json('pets.*.post_id'));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_nearby_keeps_only_cases_inside_the_radius(string $model, string $page, string $endpoint): void
    {
        $near = $this->activeCase($model, lat: -34.62, lng: -58.40);
        $this->activeCase($model, lat: -34.75, lng: -58.38);
        $this->activeCase($model, lat: -31.42, lng: -64.18);
        $this->activeCase($model, lat: null, lng: null);

        $response = $this->fetch($endpoint, ['z' => 1, 'r' => 5, 'lat' => self::LAT, 'lng' => self::LNG]);

        $this->assertSame([$near->id], $response->json('pets.*.post_id'));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_filters_combine_and_do_not_share_cached_pages(string $model, string $page, string $endpoint): void
    {
        $nearDog = $this->activeCase($model, species: Species::DOG);
        $nearCat = $this->activeCase($model, species: Species::CAT);
        $farDog = $this->activeCase($model, species: Species::DOG, lat: -31.42, lng: -64.18);

        $this->assertCount(3, $this->fetch($endpoint)->json('pets'));
        $this->assertEqualsCanonicalizing([$nearDog->id, $farDog->id], $this->fetch($endpoint, ['s' => 'D'])->json('pets.*.post_id'));
        $this->assertEqualsCanonicalizing([$nearDog->id, $nearCat->id], $this->fetch($endpoint, ['z' => 1, 'r' => 25, 'lat' => self::LAT, 'lng' => self::LNG])->json('pets.*.post_id'));
        $this->assertSame([$nearDog->id], $this->fetch($endpoint, ['s' => 'D', 'z' => 1, 'r' => 25, 'lat' => self::LAT, 'lng' => self::LNG])->json('pets.*.post_id'));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_malformed_cookie_lists_everything(string $model, string $page, string $endpoint): void
    {
        $this->activeCase($model, species: Species::DOG);
        $this->activeCase($model, species: Species::CAT);

        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, '{not json')
            ->withCredentials()
            ->postJson(route($endpoint));

        $response->assertOk();
        $this->assertCount(2, $response->json('pets'));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listings')]
    public function test_skips_posts_whose_pet_no_longer_exists(string $model, string $page, string $endpoint): void
    {
        $kept = $this->activeCase($model);
        $orphan = $this->activeCase($model);
        $orphan->petable->forceDelete();

        $this->assertSame([$kept->id], $this->fetch($endpoint)->json('pets.*.post_id'));
    }

    /**
     * @param  array<string, mixed>|null  $cookie
     */
    private function fetch(string $endpoint, ?array $cookie = null): TestResponse
    {
        $request = $cookie === null ? $this : $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode($cookie));

        return $request->withCredentials()->postJson(route($endpoint))->assertOk();
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function activeCase(string $model, ?Species $species = null, ?float $lat = self::LAT, ?float $lng = self::LNG, array $attributes = []): Model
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
}
