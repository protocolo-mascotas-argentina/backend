<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Map\PetMapController;
use App\Http\Controllers\API\Map\PetMatchMapController;
use App\Http\Controllers\MapsController;
use App\Http\Controllers\SimilarFoundMapsController;
use App\Http\Controllers\SimilarLostMapsController;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MapsController::class)]
#[CoversClass(PetMapController::class)]
#[CoversClass(PetMatchMapController::class)]
#[CoversClass(SimilarFoundMapsController::class)]
#[CoversClass(SimilarLostMapsController::class)]
class MapsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_page_renders_with_improved_ui_controls(): void
    {
        $response = $this->get(route('maps'));

        $response->assertOk();
        $response->assertViewIs('map');
        $response->assertSee('id="map-panel"', false);
        $response->assertSee('id="map-legend"', false);
        $response->assertSee('id="map-species"', false);
        $response->assertSee('id="map-matches-toggle"', false);
        $response->assertSee('id="map-locate"', false);
        $response->assertSee('id="map-loading"', false);
        $response->assertSee('markerclusterer', false);
    }

    public function test_map_filter_panel_can_be_collapsed(): void
    {
        $response = $this->get(route('maps'));

        $response->assertOk();
        $response->assertSee('id="map-panel-toggle"', false);
        $response->assertSee('aria-controls="map-panel-body"', false);
        $response->assertSee('id="map-panel-body"', false);
        $response->assertSee('id="map-filters-dot"', false);
    }

    public function test_map_filter_panel_is_a_bottom_sheet_on_phones(): void
    {
        $response = $this->get(route('maps'));

        $response->assertOk();
        $response->assertSee('h-[calc(100dvh-57px)]', false);
        $response->assertSee('rounded-t-2xl', false);
        $response->assertSee('max-h-[50dvh]', false);
    }

    public function test_map_pet_popup_is_a_compact_escaped_card(): void
    {
        $response = $this->get(route('maps'));

        $response->assertOk();
        $response->assertSee('id="map-pet-card"', false);
        $response->assertSee('escapeHtml(pet.story)', false);
        $response->assertDontSee('MASCOTA EXTRAVIADA', false);
    }

    public function test_map_labels_found_pets_as_in_transit(): void
    {
        $response = $this->get(route('maps'));

        $response->assertOk();
        $response->assertSee("label: 'En Tránsito'", false);
        $response->assertSee("title: 'En Tránsito'", false);
        $response->assertDontSee("'Encontradas'", false);
    }

    public function test_map_similarities_icon_is_a_valid_svg(): void
    {
        $response = $this->get(route('maps'));

        $response->assertOk();
        $response->assertSee('id="map-matches-icon"', false);
        $response->assertDontSee('M13.5 6a3 3 0 1 0 0 .01', false);
    }

    public function test_pets_api_returns_normalized_species(): void
    {
        $dogLocation = Location::factory()->create(['lat' => -34.6, 'lng' => -58.4]);
        $catLocation = Location::factory()->create(['lat' => -34.6, 'lng' => -58.4]);

        LostPet::factory()->create(['species' => 'dog', 'location_id' => $dogLocation->id]);
        FoundPet::factory()->create(['species' => 'cat', 'location_id' => $catLocation->id]);

        $response = $this->getJson('/api/pets?'.http_build_query([
            'northEast' => json_encode(['lat' => -34.5, 'lng' => -58.3]),
            'southWest' => json_encode(['lat' => -34.7, 'lng' => -58.5]),
        ]));

        $response->assertOk();

        $species = collect($response->json('pets'))->pluck('species')->sort()->values()->all();
        $this->assertSame(['cat', 'dog'], $species);
    }

    public function test_pets_api_reports_result_cap_metadata(): void
    {
        $location = Location::factory()->create(['lat' => -34.6, 'lng' => -58.4]);
        LostPet::factory()->create(['species' => 'dog', 'location_id' => $location->id]);

        $response = $this->getJson('/api/pets?'.http_build_query([
            'northEast' => json_encode(['lat' => -34.5, 'lng' => -58.3]),
            'southWest' => json_encode(['lat' => -34.7, 'lng' => -58.5]),
        ]));

        $response->assertOk();
        $response->assertJsonPath('limit', 500);
        $response->assertJsonPath('truncated', false);
    }

    public function test_pet_matches_api_returns_confirmed_match_endpoints(): void
    {
        $lostPet = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create(['lat' => -34.6, 'lng' => -58.4])->id,
        ]);
        $foundPet = FoundPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create(['lat' => -34.7, 'lng' => -58.5])->id,
        ]);

        $confirmed = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'match' => 90,
            'score' => 90,
            'distance' => 5,
            'version' => 1,
            'votes_balance' => 0,
        ]);

        // Weak match below the threshold must be excluded.
        PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'match' => 40,
            'score' => 40,
            'distance' => 5,
            'version' => 1,
            'votes_balance' => 0,
        ]);

        $response = $this->getJson('/api/pet-matches');

        $response->assertOk();
        $response->assertJsonCount(1, 'matches');
        $response->assertJsonPath('matches.0.id', $confirmed->id);
        $response->assertJsonPath('matches.0.match', 90);
        $response->assertJsonPath('matches.0.lost.lat', -34.6);
        $response->assertJsonPath('matches.0.found.lng', -58.5);
    }

    public function test_similar_found_map_centres_on_the_lost_post(): void
    {
        $lostPet = LostPet::factory()->create([
            'location_id' => Location::factory()->create(['lat' => -31.4, 'lng' => -64.2])->id,
        ]);

        $response = $this->get(route('similar-found.index', $lostPet));

        $response->assertOk();
        $response->assertViewIs('map');
        $response->assertViewHas('viewCenter', ['lat' => -31.4, 'lng' => -64.2]);
    }

    public function test_similar_lost_map_centres_on_the_found_post(): void
    {
        $foundPet = FoundPet::factory()->create([
            'location_id' => Location::factory()->create(['lat' => -32.9, 'lng' => -60.6])->id,
        ]);

        $response = $this->get(route('similar-lost.index', $foundPet));

        $response->assertOk();
        $response->assertViewHas('viewCenter', ['lat' => -32.9, 'lng' => -60.6]);
    }

    public function test_similar_map_falls_back_to_the_default_centre_without_coordinates(): void
    {
        $lostPet = LostPet::factory()->create([
            'location_id' => Location::factory()->create(['lat' => null, 'lng' => null])->id,
        ]);

        $response = $this->get(route('similar-found.index', $lostPet));

        $response->assertOk();
        $response->assertViewHas('viewCenter', MapsController::DEFAULT_CENTER);
    }
}
