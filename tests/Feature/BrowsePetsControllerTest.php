<?php

namespace Tests\Feature;

use App\Enums\ColorTolerance;
use App\Http\Controllers\BrowsePetsController;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Feed\PetWallFeed;
use App\Services\Process\Color\ColorCompare;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BrowsePetsController::class)]
class BrowsePetsControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_browse_page_loads_with_defaults(): void
    {
        LostPet::factory()->count(3)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(200);
        $response->assertViewIs('browse.index');
        $response->assertViewHas('condition', 'lost');
        $response->assertViewHas('sort', 'newest');
    }

    public function test_browse_filters_by_condition_found(): void
    {
        $foundCount = FoundPet::where('status', PostStatus::ACTIVE->value)->count();
        FoundPet::factory()->count(3)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('browse-pets.index', ['condition' => 'found']));

        $response->assertStatus(200);
        $response->assertViewHas('condition', 'found');
        $this->assertEquals($foundCount + 3, $response->viewData('pets')->total());
    }

    public function test_browse_filters_by_condition_seen(): void
    {
        $seenCount = SeenPet::where('status', PostStatus::ACTIVE->value)->count();
        SeenPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('browse-pets.index', ['condition' => 'seen']));

        $response->assertStatus(200);
        $response->assertViewHas('condition', 'seen');
        $this->assertEquals($seenCount + 2, $response->viewData('pets')->total());
    }

    public function test_browse_filters_by_species_dog(): void
    {
        $dogCount = LostPet::where('status', PostStatus::ACTIVE->value)
            ->where('species', Species::DOG->value)
            ->count();

        LostPet::factory()->count(2)->create([
            'status' => PostStatus::ACTIVE->value,
            'species' => Species::DOG->value,
        ]);
        LostPet::factory()->count(3)->create([
            'status' => PostStatus::ACTIVE->value,
            'species' => Species::CAT->value,
        ]);

        $response = $this->get(route('browse-pets.index', ['species' => Species::DOG->value]));

        $response->assertStatus(200);
        $this->assertEquals($dogCount + 2, $response->viewData('pets')->total());
    }

    public function test_browse_filters_by_gender(): void
    {
        $maleCount = LostPet::where('status', PostStatus::ACTIVE->value)
            ->where('gender', 'M')
            ->count();

        LostPet::factory()->count(2)->create([
            'status' => PostStatus::ACTIVE->value,
            'gender' => 'M',
        ]);
        LostPet::factory()->count(3)->create([
            'status' => PostStatus::ACTIVE->value,
            'gender' => 'F',
        ]);

        $response = $this->get(route('browse-pets.index', ['gender' => 'M']));

        $response->assertStatus(200);
        $this->assertEquals($maleCount + 2, $response->viewData('pets')->total());
    }

    public function test_browse_filters_by_state(): void
    {
        $uniqueState = 'TestStateUnique_'.uniqid();
        $locationBsAs = Location::factory()->create(['state' => $uniqueState]);
        $locationCba = Location::factory()->create(['state' => 'Córdoba']);

        LostPet::factory()->count(2)->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $locationBsAs->id,
        ]);
        LostPet::factory()->count(1)->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $locationCba->id,
        ]);

        $response = $this->get(route('browse-pets.index', ['state' => $uniqueState]));

        $response->assertStatus(200);
        $this->assertEquals(2, $response->viewData('pets')->total());
    }

    public function test_browse_excludes_expired_by_default(): void
    {
        $activeCount = LostPet::where('status', PostStatus::ACTIVE->value)->count();
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->count(3)->create(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(200);
        $this->assertEquals($activeCount + 2, $response->viewData('pets')->total());
    }

    public function test_browse_includes_expired_when_toggled(): void
    {
        $allCount = LostPet::whereIn('status', [PostStatus::ACTIVE->value, PostStatus::EXPIRED->value])->count();
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->count(3)->create(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('browse-pets.index', ['include_expired' => '1']));

        $response->assertStatus(200);
        $this->assertEquals($allCount + 5, $response->viewData('pets')->total());
    }

    public function test_browse_excludes_reunited_by_default(): void
    {
        $activeCount = LostPet::where('status', PostStatus::ACTIVE->value)->count();
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->count(3)->create(['status' => PostStatus::REUNITED->value]);

        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(200);
        $this->assertEquals($activeCount + 2, $response->viewData('pets')->total());
    }

    public function test_browse_includes_reunited_when_toggled(): void
    {
        $allCount = LostPet::whereIn('status', [PostStatus::ACTIVE->value, PostStatus::REUNITED->value])->count();
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->count(3)->create(['status' => PostStatus::REUNITED->value]);

        $response = $this->get(route('browse-pets.index', ['include_reunited' => '1']));

        $response->assertStatus(200);
        $this->assertEquals($allCount + 5, $response->viewData('pets')->total());
    }

    public function test_browse_reunited_filter_appears_in_active_filters(): void
    {
        $response = $this->get(route('browse-pets.index', ['include_reunited' => '1']));

        $response->assertStatus(200);
        $activeFilters = $response->viewData('activeFilters');
        $this->assertArrayHasKey('include_reunited', $activeFilters);
        $this->assertStringContainsString('reencontradas', $activeFilters['include_reunited']);
    }

    public function test_browse_includes_both_expired_and_reunited_when_both_toggled(): void
    {
        $baseCount = LostPet::whereIn('status', [
            PostStatus::ACTIVE->value,
            PostStatus::EXPIRED->value,
            PostStatus::REUNITED->value,
        ])->count();

        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->count(3)->create(['status' => PostStatus::EXPIRED->value]);
        LostPet::factory()->count(2)->create(['status' => PostStatus::REUNITED->value]);

        $response = $this->get(route('browse-pets.index', ['include_expired' => '1', 'include_reunited' => '1']));

        $response->assertStatus(200);
        $this->assertEquals($baseCount + 7, $response->viewData('pets')->total());
    }

    public function test_browse_sorts_by_newest_by_default(): void
    {
        $older = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => now()->subDays(5),
        ]);
        $newer = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => now(),
        ]);

        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(200);
        $firstId = $response->viewData('pets')->first()->id;
        $this->assertEquals($newer->id, $firstId);
    }

    public function test_browse_sorts_by_oldest(): void
    {
        $baseTime = now()->subDays(30);
        $older = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => $baseTime,
        ]);
        $newer = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => $baseTime->copy()->addDays(1),
        ]);

        $response = $this->get(route('browse-pets.index', ['sort' => 'oldest']));

        $response->assertStatus(200);
        $firstId = $response->viewData('pets')->first()->id;
        $this->assertEquals($older->id, $firstId);
    }

    public function test_browse_shows_active_filter_chips(): void
    {
        $response = $this->get(route('browse-pets.index', [
            'condition' => 'found',
            'species' => Species::DOG->value,
            'state' => 'Córdoba',
        ]));

        $response->assertStatus(200);
        $activeFilters = $response->viewData('activeFilters');
        $this->assertArrayHasKey('condition', $activeFilters);
        $this->assertArrayHasKey('species', $activeFilters);
        $this->assertArrayHasKey('state', $activeFilters);
    }

    public function test_browse_states_are_passed_to_view(): void
    {
        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(200);
        $states = $response->viewData('states');
        $this->assertNotEmpty($states);
        $this->assertArrayHasKey('Buenos Aires', $states);
    }

    public function test_browse_empty_state_shows_no_results_message(): void
    {
        $uniqueState = 'EmptyStateUnique_'.uniqid();

        $response = $this->get(route('browse-pets.index', ['state' => $uniqueState]));

        $response->assertStatus(200);
        $response->assertSee('Sin resultados');
    }

    public function test_browse_filters_by_size(): void
    {
        $mediumCount = LostPet::whereHas('petable', fn ($q) => $q->where('size', 3))
            ->where('status', PostStatus::ACTIVE->value)
            ->count();

        $petMedium1 = Pet::factory()->create(['size' => 3]);
        $petMedium2 = Pet::factory()->create(['size' => 3]);
        $petLarge = Pet::factory()->create(['size' => 4]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petMedium1->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petMedium2->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petLarge->id]);

        $response = $this->get(route('browse-pets.index', ['size' => 3]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertEquals($mediumCount + 2, $response->viewData('pets')->total());
        $this->assertContains($petMedium1->id, $ids);
        $this->assertContains($petMedium2->id, $ids);
        $this->assertNotContains($petLarge->id, $ids);
    }

    public function test_browse_size_filter_appears_in_active_filters(): void
    {
        $response = $this->get(route('browse-pets.index', ['size' => 3]));

        $response->assertStatus(200);
        $activeFilters = $response->viewData('activeFilters');
        $this->assertArrayHasKey('size', $activeFilters);
        $this->assertStringContainsString('Mediano', $activeFilters['size']);
    }

    public function test_browse_size_strict_returns_exact_size_only(): void
    {
        $petSmall = Pet::factory()->create(['size' => 2]);
        $petMedium = Pet::factory()->create(['size' => 3]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petSmall->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petMedium->id]);

        $response = $this->get(route('browse-pets.index', ['size' => 3, 'color_tolerance' => 'strict']));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertContains($petMedium->id, $ids);
        $this->assertNotContains($petSmall->id, $ids);
    }

    public function test_browse_size_loose_includes_adjacent_sizes(): void
    {
        $petSmall = Pet::factory()->create(['size' => 2]);
        $petMedium = Pet::factory()->create(['size' => 3]);
        $petLarge = Pet::factory()->create(['size' => 4]);
        $petXL = Pet::factory()->create(['size' => 5]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petSmall->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petMedium->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petLarge->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petXL->id]);

        $response = $this->get(route('browse-pets.index', ['size' => 3, 'color_tolerance' => 'loose']));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        // size 2, 3, 4 are all within ±1 of size 3
        $this->assertContains($petSmall->id, $ids);
        $this->assertContains($petMedium->id, $ids);
        $this->assertContains($petLarge->id, $ids);
        // size 5 is 2 steps away — outside loose range
        $this->assertNotContains($petXL->id, $ids);
    }

    public function test_browse_size_loose_clamps_at_boundaries(): void
    {
        $petXS = Pet::factory()->create(['size' => 1]);
        $petSmall = Pet::factory()->create(['size' => 2]);
        $petMedium = Pet::factory()->create(['size' => 3]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petXS->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petSmall->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petMedium->id]);

        // size=1 loose → range [max(1,0), min(5,2)] = [1, 2]
        $response = $this->get(route('browse-pets.index', ['size' => 1, 'color_tolerance' => 'loose']));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertContains($petXS->id, $ids);
        $this->assertContains($petSmall->id, $ids);
        $this->assertNotContains($petMedium->id, $ids);
    }

    public function test_browse_filters_by_coat_length(): void
    {
        $shortCount = LostPet::whereHas('petable', fn ($q) => $q->where('coat_length', 1))
            ->where('status', PostStatus::ACTIVE->value)
            ->count();

        $petShort = Pet::factory()->create(['coat_length' => 1]);
        $petLong = Pet::factory()->create(['coat_length' => 3]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petShort->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petLong->id]);

        $response = $this->get(route('browse-pets.index', ['coat_length' => 1]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertEquals($shortCount + 1, $response->viewData('pets')->total());
        $this->assertContains($petShort->id, $ids);
        $this->assertNotContains($petLong->id, $ids);
    }

    public function test_browse_filters_by_coat_length_zero_hairless(): void
    {
        $hairlessCount = LostPet::whereHas('petable', fn ($q) => $q->where('coat_length', 0))
            ->where('status', PostStatus::ACTIVE->value)
            ->count();

        $petHairless = Pet::factory()->create(['coat_length' => 0]);
        $petShort = Pet::factory()->create(['coat_length' => 1]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petHairless->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petShort->id]);

        $response = $this->get(route('browse-pets.index', ['coat_length' => 0]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertEquals($hairlessCount + 1, $response->viewData('pets')->total());
        $this->assertContains($petHairless->id, $ids);
        $this->assertNotContains($petShort->id, $ids);
    }

    public function test_browse_coat_length_filter_appears_in_active_filters(): void
    {
        $response = $this->get(route('browse-pets.index', ['coat_length' => 2]));

        $response->assertStatus(200);
        $activeFilters = $response->viewData('activeFilters');
        $this->assertArrayHasKey('coat_length', $activeFilters);
        $this->assertStringContainsString('Medio', $activeFilters['coat_length']);
    }

    public function test_browse_filters_by_primary_color_strict(): void
    {
        $black = '#000000';
        $white = '#FFFFFF';

        $pet1 = Pet::factory()->create(['coat_color_1' => $black]);
        $pet2 = Pet::factory()->create(['coat_color_1' => $white]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet1->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet2->id]);

        $response = $this->get(route('browse-pets.index', [
            'coat_color_1' => $black,
            'color_tolerance' => 'strict',
        ]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertContains($pet1->id, $ids);
        $this->assertNotContains($pet2->id, $ids);
    }

    public function test_browse_color_loose_tolerance_groups_similar_shades(): void
    {
        $darkBrown = '#654321';
        $lightBrown = '#B5651D';
        // Gold (#FFD700) is ~83 Lab distance from dark brown — outside loose range (80)
        $gold = '#FFD700';

        $pet1 = Pet::factory()->create(['coat_color_1' => $darkBrown]);
        $pet2 = Pet::factory()->create(['coat_color_1' => $lightBrown]);
        $petGold = Pet::factory()->create(['coat_color_1' => $gold]);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet1->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet2->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petGold->id]);

        $response = $this->get(route('browse-pets.index', [
            'coat_color_1' => $darkBrown,
            'color_tolerance' => 'loose',
        ]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();

        // Dark brown and light brown should both be found under loose tolerance (~87 distance)
        $this->assertContains($pet1->id, $ids);
        $this->assertContains($pet2->id, $ids);
        // Gold is ~83 Lab distance from dark brown — outside loose range (80)
        $this->assertNotContains($petGold->id, $ids);
    }

    public function test_browse_filters_by_secondary_color(): void
    {
        $black = '#000000';

        $pet1 = Pet::factory()->create(['coat_color_2' => $black]);
        $pet2 = Pet::factory()->create(['coat_color_2' => '#FFFFFF']);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet1->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet2->id]);

        $response = $this->get(route('browse-pets.index', [
            'coat_color_2' => $black,
            'color_tolerance' => 'strict',
        ]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertContains($pet1->id, $ids);
        $this->assertNotContains($pet2->id, $ids);
    }

    public function test_browse_color_filter_appears_in_active_filters(): void
    {
        $response = $this->get(route('browse-pets.index', [
            'coat_color_1' => '#000000',
            'color_tolerance' => 'loose',
        ]));

        $response->assertStatus(200);
        $activeFilters = $response->viewData('activeFilters');
        $this->assertArrayHasKey('coat_color_1', $activeFilters);
        $this->assertArrayHasKey('color_tolerance', $activeFilters);
        $this->assertStringContainsString('Amplio', $activeFilters['color_tolerance']);
    }

    public function test_browse_coat_colors_passed_to_view(): void
    {
        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(200);
        $this->assertNotEmpty($response->viewData('coatColors'));
        $this->assertNotEmpty($response->viewData('coatColorLabels'));
    }

    public function test_color_tolerance_strict_rejects_an_opposite_shade(): void
    {
        $distance = app(ColorCompare::class)->colorDistance('#000000', '#FFFFFF');

        $this->assertGreaterThan(ColorTolerance::Strict->distanceFor(1), $distance);
        $this->assertLessThan(ColorTolerance::Strict->distanceFor(1), 0.0);
    }

    public function test_color_tolerance_is_looser_on_secondary_colors(): void
    {
        foreach (ColorTolerance::cases() as $tolerance) {
            $this->assertGreaterThan(
                $tolerance->distanceFor(1),
                $tolerance->distanceFor(2),
                "A secondary coat colour must be judged more loosely than the primary one ({$tolerance->value})."
            );
        }
    }

    public function test_browse_ajax_returns_json_with_html(): void
    {
        LostPet::factory()->count(3)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('browse-pets.index'), [
            'X-Browse-Ajax' => '1',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['html', 'total', 'activeFilters']);
        $this->assertIsString($response->json('html'));
        $this->assertIsInt($response->json('total'));
    }

    public function test_browse_ajax_html_contains_pet_grid(): void
    {
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('browse-pets.index', ['condition' => 'lost']), [
            'X-Browse-Ajax' => '1',
        ]);

        $response->assertStatus(200);
        $html = $response->json('html');
        $this->assertStringContainsString('grid', $html);
    }

    public function test_browse_ajax_respects_filters(): void
    {
        $activeCount = LostPet::where('status', PostStatus::ACTIVE->value)->count();
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->count(5)->create(['status' => PostStatus::EXPIRED->value]);

        $response = $this->get(route('browse-pets.index'), [
            'X-Browse-Ajax' => '1',
        ]);

        $response->assertStatus(200);
        $this->assertEquals($activeCount + 2, $response->json('total'));
    }

    public function test_browse_loose_color_returns_at_least_as_much_as_strict(): void
    {
        $darkBrown = '#654321';

        $pet = Pet::factory()->create(['coat_color_1' => '#B5651D']);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $pet->id]);

        $strict = $this->get(route('browse-pets.index', [
            'coat_color_1' => $darkBrown,
            'color_tolerance' => 'strict',
        ]))->viewData('pets');

        $loose = $this->get(route('browse-pets.index', [
            'coat_color_1' => $darkBrown,
            'color_tolerance' => 'loose',
        ]))->viewData('pets');

        $this->assertGreaterThanOrEqual($strict->total(), $loose->total());
        $this->assertContains($pet->id, $loose->pluck('petable_id')->toArray());
        $this->assertNotContains($pet->id, $strict->pluck('petable_id')->toArray());
    }

    public function test_browse_filters_by_tail_length_natural(): void
    {
        $petNatural = Pet::factory()->create(['tail_length' => 1]);
        $petCortada = Pet::factory()->create(['tail_length' => 0]);
        $naturalCount = LostPet::where('status', PostStatus::ACTIVE->value)
            ->whereHas('petable', fn ($q) => $q->where('tail_length', 1))
            ->count();

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petNatural->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petCortada->id]);

        $response = $this->get(route('browse-pets.index', ['tail_length' => 1]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertEquals($naturalCount + 1, $response->viewData('pets')->total());
        $this->assertContains($petNatural->id, $ids);
        $this->assertNotContains($petCortada->id, $ids);
    }

    public function test_browse_filters_by_tail_length_zero_cortada(): void
    {
        $petCortada = Pet::factory()->create(['tail_length' => 0]);
        $petNatural = Pet::factory()->create(['tail_length' => 1]);
        $cortadaCount = LostPet::where('status', PostStatus::ACTIVE->value)
            ->whereHas('petable', fn ($q) => $q->where('tail_length', 0))
            ->count();

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petCortada->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petNatural->id]);

        $response = $this->get(route('browse-pets.index', ['tail_length' => 0]));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertEquals($cortadaCount + 1, $response->viewData('pets')->total());
        $this->assertContains($petCortada->id, $ids);
        $this->assertNotContains($petNatural->id, $ids);
    }

    public function test_browse_filters_by_breed(): void
    {
        $petLabrador = Pet::factory()->create(['breed' => 'Labrador Retriever']);
        $petPoodle = Pet::factory()->create(['breed' => 'Poodle']);

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petLabrador->id]);
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'petable_id' => $petPoodle->id]);

        $response = $this->get(route('browse-pets.index', ['breed' => 'labrador']));

        $response->assertStatus(200);
        $ids = $response->viewData('pets')->pluck('petable_id')->toArray();
        $this->assertContains($petLabrador->id, $ids);
        $this->assertNotContains($petPoodle->id, $ids);
    }

    public function test_browse_breed_filter_appears_in_active_filters(): void
    {
        $response = $this->get(route('browse-pets.index', ['breed' => 'Labrador']));

        $response->assertStatus(200);
        $activeFilters = $response->viewData('activeFilters');
        $this->assertArrayHasKey('breed', $activeFilters);
        $this->assertStringContainsString('Labrador', $activeFilters['breed']);
    }

    public function test_guest_can_make_five_ajax_lookups(): void
    {
        for ($i = 0; $i < BrowsePetsController::GUEST_LOOKUP_LIMIT; $i++) {
            $response = $this->get(route('browse-pets.index'), ['X-Browse-Ajax' => '1']);
            $response->assertStatus(200);
            $this->assertFalse((bool) ($response->json('limited') ?? false));
        }
    }

    public function test_guest_is_limited_after_five_ajax_lookups(): void
    {
        for ($i = 0; $i < BrowsePetsController::GUEST_LOOKUP_LIMIT; $i++) {
            $this->get(route('browse-pets.index'), ['X-Browse-Ajax' => '1']);
        }

        $response = $this->get(route('browse-pets.index'), ['X-Browse-Ajax' => '1']);

        $response->assertStatus(200);
        $response->assertJson(['limited' => true]);
    }

    public function test_masonry_initial_next_cursor_is_encoded_string(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        LostPet::factory()->count(BrowsePetsController::MASONRY_PER_PAGE + 1)->create([
            'status' => PostStatus::ACTIVE->value,
        ]);

        $response = $this->get(route('browse-pets.masonry'));

        $response->assertStatus(200);
        $response->assertViewIs('browse.masonry');

        $nextCursor = $response->viewData('nextCursor');
        $this->assertIsString($nextCursor, 'initial nextCursor must be encoded string, not raw array — otherwise JS sends "[object Object]" and server refetches newest, producing dupes');
        $this->assertNotEmpty($nextCursor);

        // Decode round-trip — confirms encoded payload is valid for masonryFetch consumption.
        $decoded = app(PetWallFeed::class)->decodeCursor($nextCursor);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('lost', $decoded);
    }

    public function test_masonry_next_cursor_is_null_when_no_more_pages(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('browse-pets.masonry'));

        $response->assertStatus(200);
        $this->assertNull($response->viewData('nextCursor'));
    }

    public function test_authenticated_user_is_not_limited_by_guest_lookup_cap(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        for ($i = 0; $i <= BrowsePetsController::GUEST_LOOKUP_LIMIT + 2; $i++) {
            $response = $this->get(route('browse-pets.index'), ['X-Browse-Ajax' => '1']);
            $response->assertStatus(200);
            $this->assertNull($response->json('limited'));
        }
    }
}
