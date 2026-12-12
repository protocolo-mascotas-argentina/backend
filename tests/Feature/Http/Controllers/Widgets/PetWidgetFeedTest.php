<?php

namespace Tests\Feature\Http\Controllers\Widgets;

use App\Http\Controllers\Widgets\FestivePetsController;
use App\Http\Controllers\Widgets\FoundPetsController;
use App\Http\Controllers\Widgets\NearbyPetsController;
use App\Http\Controllers\Widgets\ReunitedPetsController;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Widgets\FestivePetWidgetSpec;
use App\Services\Widgets\PetWidgetFeed;
use App\Services\Widgets\PetWidgetSpec;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(PetWidgetFeed::class)]
#[CoversClass(PetWidgetSpec::class)]
#[CoversClass(FestivePetWidgetSpec::class)]
#[CoversClass(NearbyPetsController::class)]
#[CoversClass(FoundPetsController::class)]
#[CoversClass(ReunitedPetsController::class)]
#[CoversClass(FestivePetsController::class)]
class PetWidgetFeedTest extends TestCase
{
    use DatabaseTransactions;

    private const OBELISCO = ['lat' => -34.6037, 'lng' => -58.3816];

    /**
     * Every widget answers with the same envelope and the same row shape, so an
     * embedding site can read them all with one script.
     *
     * @return array<string, array{string, int}>
     */
    public static function widgets(): array
    {
        return [
            'nearby lost' => ['widgets.nearby.index', 25],
            'nearby found' => ['widgets.found.index', 250],
            'reunited' => ['widgets.reunited.index', 500],
            'festive' => ['widgets.festive.index', 25],
        ];
    }

    #[DataProvider('widgets')]
    public function test_widget_answers_with_its_own_radius(string $route, int $radius): void
    {
        $response = $this->getJson(route($route));

        $response->assertOk();
        $response->assertJson(['success' => true, 'radius' => $radius]);
    }

    public function test_lost_widget_lists_a_recent_active_post_with_every_row_key(): void
    {
        $post = $this->lostPost(['lost_at' => now()->subDays(5)]);

        $row = $this->firstRow('widgets.nearby.index');

        $this->assertSame($post->id, $row['id']);
        $this->assertSame($post->petable_id, $row['post_id']);
        $this->assertSame('lost', $row['status']);
        $this->assertSame('Luna', $row['name']);
        $this->assertSame('Pequeña y juguetona', $row['description']);
        $this->assertSame('', $row['collarDescription'], 'A lost post keeps its collar description for verifying the owner.');
        $this->assertSame(5, $row['runtime']);
        $this->assertNull($row['distance']);
        $this->assertArrayHasKey('latitude', $row);
        $this->assertArrayHasKey('longitude', $row);
        $this->assertArrayHasKey('picture', $row);
        $this->assertArrayHasKey('thumbnail', $row);
        $this->assertArrayHasKey('area', $row);
        $this->assertArrayHasKey('details', $row);
        $this->assertArrayHasKey('link', $row);
    }

    public function test_found_widget_reads_its_own_date_column(): void
    {
        $this->foundPost(['found_at' => now()->subDays(3)]);

        $row = $this->firstRow('widgets.found.index');

        $this->assertSame('found', $row['status']);
        $this->assertSame(3, $row['runtime']);
    }

    public function test_posts_older_than_the_recent_window_are_left_out(): void
    {
        $this->lostPost(['lost_at' => now()->subDays(120)]);

        $this->assertSame([], $this->getJson(route('widgets.nearby.index'))->json('pets'));
    }

    public function test_a_widget_only_shows_posts_in_its_own_state(): void
    {
        $this->lostPost(['lost_at' => now()->subDays(5), 'status' => PostStatus::ACTIVE->value]);

        $this->assertSame([], $this->getJson(route('widgets.reunited.index'))->json('pets'));
    }

    /**
     * The reunion widget used to hand back the pet's bare name as the
     * description, because `??` binds looser than `.` — so the sentence was
     * only ever seen by a post with no name at all.
     */
    public function test_reunion_row_says_the_pet_is_home(): void
    {
        $this->lostPost([
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::REUNITED->value,
            'reunited_at' => now()->subDay(),
        ]);

        $row = $this->firstRow('widgets.reunited.index');

        $this->assertSame('Luna ya está con su familia.', $row['description']);
        $this->assertSame('lost', $row['status']);
    }

    public function test_festive_widget_keeps_only_pets_lost_on_a_fireworks_night(): void
    {
        $this->travelTo(now()->parse('2026-01-05'));

        $this->lostPost(['lost_at' => '2026-01-01']);
        $this->lostPost(['lost_at' => '2025-12-24']);
        $this->lostPost(['lost_at' => '2025-12-28']);

        $dates = collect($this->getJson(route('widgets.festive.index'))->json('pets'))
            ->pluck('runtime');

        $this->assertCount(2, $dates);
    }

    public function test_a_located_viewer_gets_distances_and_the_nearest_post_first(): void
    {
        $far = $this->lostPost(['lost_at' => now()->subDays(5)], ['lat' => -34.70, 'lng' => -58.3816]);
        $near = $this->lostPost(['lost_at' => now()->subDays(6)], ['lat' => -34.61, 'lng' => -58.3816]);

        $pets = $this->getJson(route('widgets.nearby.index', self::viewerAtObelisco()))->json('pets');

        $this->assertCount(2, $pets);
        $this->assertSame($near->id, $pets[0]['id']);
        $this->assertSame($far->id, $pets[1]['id']);
        $this->assertLessThan($pets[1]['distance'], $pets[0]['distance']);
    }

    public function test_posts_outside_the_radius_are_dropped(): void
    {
        $this->lostPost(['lost_at' => now()->subDays(5)], ['lat' => -31.4, 'lng' => -64.18]);

        $this->assertSame([], $this->getJson(route('widgets.nearby.index', self::viewerAtObelisco()))->json('pets'));
    }

    /**
     * A browser with no fix sends 0/0; that is not a place, so the widget must
     * fall back to the nationwide list rather than geofencing around it.
     */
    public function test_a_zero_coordinate_is_treated_as_no_position(): void
    {
        $this->lostPost(['lost_at' => now()->subDays(5)], ['lat' => -31.4, 'lng' => -64.18]);

        $pets = $this->getJson(route('widgets.nearby.index', ['latitude' => 0, 'longitude' => 0]))->json('pets');

        $this->assertCount(1, $pets);
        $this->assertNull($pets[0]['distance']);
    }

    /**
     * The Obelisco as the browser reports it: the query keys the widget reads.
     *
     * @return array<string, float>
     */
    private static function viewerAtObelisco(): array
    {
        return [
            'latitude' => self::OBELISCO['lat'],
            'longitude' => self::OBELISCO['lng'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $coordinates
     */
    private function lostPost(array $attributes = [], array $coordinates = []): LostPet
    {
        return LostPet::factory()->create([
            'pet_name' => 'Luna',
            'petable_type' => Pet::class,
            'petable_id' => $this->pet()->id,
            'location_id' => $this->location($coordinates)->id,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function foundPost(array $attributes = []): FoundPet
    {
        return FoundPet::factory()->create([
            'pet_name' => 'Luna',
            'petable_type' => Pet::class,
            'petable_id' => $this->pet()->id,
            'location_id' => $this->location()->id,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }

    private function pet(): Pet
    {
        return Pet::factory()->create([
            'name' => 'Luna',
            'description' => 'Pequeña y juguetona',
            'collar' => 'Y',
            'collar_description' => 'Collar rojo',
        ]);
    }

    /**
     * @param  array<string, mixed>  $coordinates
     */
    private function location(array $coordinates = []): Location
    {
        return Location::factory()->create([
            'lat' => self::OBELISCO['lat'],
            'lng' => self::OBELISCO['lng'],
            ...$coordinates,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function firstRow(string $route): array
    {
        $pets = $this->getJson(route($route))->assertOk()->json('pets');

        $this->assertNotEmpty($pets, "{$route} returned no rows");

        return $pets[0];
    }
}
