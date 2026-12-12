<?php

namespace Tests\Feature\Posts;

use App\Actions\GeoCodeAddressString;
use App\Enums\ColorTolerance;
use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetPostQuery::class)]
#[CoversClass(PetPostFilters::class)]
class PetPostQueryTest extends TestCase
{
    use DatabaseTransactions;

    private function petPosts(): PetPostQuery
    {
        return app(PetPostQuery::class);
    }

    /**
     * @param  array<string, mixed>  $petAttributes
     * @param  array<string, mixed>  $postAttributes
     */
    private function lostPet(array $petAttributes = [], array $postAttributes = []): LostPet
    {
        $pet = Pet::factory()->create($petAttributes);

        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            ...$postAttributes,
        ]);
    }

    /**
     * @param  iterable<int, mixed>  $results
     * @return array<int, int>
     */
    private function ids(iterable $results): array
    {
        return collect($results)->pluck('id')->all();
    }

    public function test_it_only_returns_posts_of_the_asked_for_kind(): void
    {
        $lost = $this->lostPet();
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $results = $this->petPosts()->results(PetPostFilters::activeOfKind(PetPostKind::Lost));

        $tokens = collect($results)->pluck('token')->all();

        $this->assertContains($lost->token, $tokens);
        $this->assertNotContains($found->token, $tokens);
        $this->assertSame([LostPet::class], collect($results)->map(fn ($post) => $post::class)->unique()->values()->all());
    }

    public function test_it_leaves_out_posts_whose_status_was_not_asked_for(): void
    {
        $active = $this->lostPet();
        $expired = $this->lostPet([], ['status' => PostStatus::EXPIRED->value]);

        $results = $this->petPosts()->results(PetPostFilters::activeOfKind(PetPostKind::Lost));

        $this->assertContains($active->id, $this->ids($results));
        $this->assertNotContains($expired->id, $this->ids($results));
    }

    public function test_a_tolerant_coat_length_accepts_the_neighbouring_lengths(): void
    {
        $short = $this->lostPet(['coat_length' => 1]);
        $medium = $this->lostPet(['coat_length' => 2]);
        $long = $this->lostPet(['coat_length' => 3]);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatLength: 1,
            coatLengthTolerance: PetPostFilters::COAT_LENGTH_TOLERANCE,
        );

        $ids = $this->ids($this->petPosts()->results($filters));

        $this->assertContains($short->id, $ids);
        $this->assertContains($medium->id, $ids);
        $this->assertNotContains($long->id, $ids);
    }

    public function test_a_tolerant_coat_length_never_excludes_a_pet_nobody_measured(): void
    {
        $unknown = $this->lostPet(['coat_length' => null]);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatLength: 3,
            coatLengthTolerance: PetPostFilters::COAT_LENGTH_TOLERANCE,
        );

        $this->assertContains($unknown->id, $this->ids($this->petPosts()->results($filters)));
    }

    public function test_an_exact_coat_length_takes_neither_the_neighbours_nor_the_unknown(): void
    {
        $short = $this->lostPet(['coat_length' => 1]);
        $medium = $this->lostPet(['coat_length' => 2]);
        $unknown = $this->lostPet(['coat_length' => null]);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatLength: 1,
        );

        $ids = $this->ids($this->petPosts()->results($filters));

        $this->assertContains($short->id, $ids);
        $this->assertNotContains($medium->id, $ids);
        $this->assertNotContains($unknown->id, $ids);
    }

    public function test_coat_colour_is_matched_by_perceptual_distance(): void
    {
        $darkBrown = $this->lostPet(['coat_color_1' => '#654321']);
        $lightBrown = $this->lostPet(['coat_color_1' => '#B5651D']);
        $gold = $this->lostPet(['coat_color_1' => '#FFD700']);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatColors: [1 => '#654321'],
            colorTolerance: ColorTolerance::Medium,
        );

        $ids = $this->ids($this->petPosts()->results($filters));

        $this->assertContains($darkBrown->id, $ids);
        $this->assertContains($lightBrown->id, $ids);
        $this->assertNotContains($gold->id, $ids);
    }

    public function test_a_pet_whose_colour_nobody_recorded_survives_a_colour_search(): void
    {
        $unknown = $this->lostPet(['coat_color_1' => null]);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatColors: [1 => '#654321'],
        );

        $this->assertContains($unknown->id, $this->ids($this->petPosts()->results($filters)));
    }

    public function test_it_reports_how_many_cases_it_looked_at_before_judging_colour(): void
    {
        $this->lostPet(['coat_color_1' => '#654321']);
        $this->lostPet(['coat_color_1' => '#FFD700']);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatColors: [1 => '#654321'],
        );

        $results = $this->petPosts()->results($filters);

        $this->assertGreaterThan($results->count(), $results->scanned);
    }

    public function test_a_province_narrows_a_search_that_has_no_radius(): void
    {
        $province = 'ProvinciaDePrueba'.uniqid();
        $inside = $this->lostPet([], ['location_id' => Location::factory()->create(['state' => $province])->id]);
        $outside = $this->lostPet([], ['location_id' => Location::factory()->create(['state' => 'Córdoba'])->id]);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            state: $province,
        );

        $ids = $this->ids($this->petPosts()->results($filters));

        $this->assertContains($inside->id, $ids);
        $this->assertNotContains($outside->id, $ids);
    }

    public function test_a_radius_keeps_only_the_cases_inside_the_circle(): void
    {
        $near = $this->lostPet([], ['location_id' => Location::factory()->create(['lat' => -34.60, 'lng' => -58.38])->id]);
        $far = $this->lostPet([], ['location_id' => Location::factory()->create(['lat' => -31.42, 'lng' => -64.18])->id]);

        $filters = PetPostFilters::activeOfKind(PetPostKind::Lost, -34.60, -58.38, 25);

        $ids = $this->ids($this->petPosts()->results($filters));

        $this->assertContains($near->id, $ids);
        $this->assertNotContains($far->id, $ids);
    }

    public function test_it_geocodes_the_town_once_and_searches_around_it(): void
    {
        $near = $this->lostPet([], ['location_id' => Location::factory()->create(['lat' => -34.60, 'lng' => -58.38])->id]);
        $far = $this->lostPet([], ['location_id' => Location::factory()->create(['lat' => -31.42, 'lng' => -64.18])->id]);

        $geocoder = new class extends GeoCodeAddressString
        {
            public int $calls = 0;

            public function execute(string $address): array
            {
                $this->calls++;

                return ['lat' => -34.60, 'lng' => -58.38];
            }
        };

        $this->app->instance(GeoCodeAddressString::class, $geocoder);

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            radiusKm: 25,
            city: 'Buenos Aires',
            state: 'Buenos Aires',
        );

        $query = $this->petPosts();
        $center = $query->center($filters);
        $ids = $this->ids($query->results($filters));

        $this->assertSame(['lat' => -34.60, 'lng' => -58.38], $center);
        $this->assertSame(1, $geocoder->calls, 'The same set of filters must only be geocoded once.');
        $this->assertContains($near->id, $ids);
        $this->assertNotContains($far->id, $ids);
    }

    public function test_a_size_search_can_accept_the_sizes_either_side(): void
    {
        $small = $this->lostPet(['size' => 2]);
        $medium = $this->lostPet(['size' => 3]);
        $extraLarge = $this->lostPet(['size' => 5]);

        $exact = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            size: 3,
        );

        $tolerant = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            size: 3,
            sizeTolerance: 1,
        );

        $exactIds = $this->ids($this->petPosts()->results($exact));
        $tolerantIds = $this->ids($this->petPosts()->results($tolerant));

        $this->assertNotContains($small->id, $exactIds);
        $this->assertContains($medium->id, $tolerantIds);
        $this->assertContains($small->id, $tolerantIds);
        $this->assertNotContains($extraLarge->id, $tolerantIds);
    }

    public function test_it_honours_a_limit(): void
    {
        $this->lostPet();
        $this->lostPet();

        $filters = PetPostFilters::activeOfKind(PetPostKind::Lost, limit: 1);

        $this->assertCount(1, $this->petPosts()->results($filters)->posts);
    }

    public function test_it_pages_results(): void
    {
        $province = 'ProvinciaPaginada'.uniqid();

        foreach (range(1, 3) as $ignored) {
            $this->lostPet([], ['location_id' => Location::factory()->create(['state' => $province])->id]);
        }

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            state: $province,
        );

        $page = $this->petPosts()->paginate($filters, 2, 1);

        $this->assertSame(3, $page->total());
        $this->assertCount(2, $page->items());
    }

    public function test_it_pages_results_that_still_have_to_be_colour_matched(): void
    {
        $province = 'ProvinciaColor'.uniqid();

        foreach (range(1, 3) as $ignored) {
            $this->lostPet(
                ['coat_color_1' => '#654321'],
                ['location_id' => Location::factory()->create(['state' => $province])->id],
            );
        }

        $this->lostPet(
            ['coat_color_1' => '#FFD700'],
            ['location_id' => Location::factory()->create(['state' => $province])->id],
        );

        $filters = new PetPostFilters(
            kind: PetPostKind::Lost,
            statuses: [PostStatus::ACTIVE->value],
            coatColors: [1 => '#654321'],
            state: $province,
        );

        $page = $this->petPosts()->paginate($filters, 2, 1);

        $this->assertSame(3, $page->total(), 'The gold pet must not be counted.');
        $this->assertCount(2, $page->items());
    }

    public function test_the_search_form_reads_both_the_new_and_the_old_field_names(): void
    {
        $request = Request::create('/api/buscar', 'GET', [
            'condition' => 'found',
            'pet_species' => Species::CAT->value,
            'pet_gender' => 'F',
            'extended_mode' => '1',
        ]);

        $filters = PetPostFilters::fromSearchRequest($request);

        $this->assertSame(PetPostKind::Found, $filters->kind);
        $this->assertSame(Species::CAT->value, $filters->species);
        $this->assertSame('F', $filters->gender);
        $this->assertContains(PostStatus::EXPIRED->value, $filters->statuses);
    }

    public function test_an_unknown_gender_is_not_a_filter(): void
    {
        $request = Request::create('/api/buscar', 'GET', ['gender' => 'U']);

        $this->assertNull(PetPostFilters::fromSearchRequest($request)->gender);
    }

    public function test_searching_by_name_looks_at_the_lost_posts(): void
    {
        $request = Request::create('/api/buscar', 'GET', [
            'condition' => 'found',
            'pet_name' => 'Bobby',
        ]);

        $filters = PetPostFilters::fromSearchRequest($request);

        $this->assertSame(PetPostKind::Lost, $filters->kind);
        $this->assertSame('Bobby', $filters->petName);
    }

    public function test_the_colour_picker_default_is_not_read_as_a_colour(): void
    {
        $request = Request::create('/api/buscar', 'GET', [
            'coat_color_1' => '#00ff00',
            'coat_color_2' => '#654321',
        ]);

        $filters = PetPostFilters::fromSearchRequest($request);

        $this->assertSame([2 => '#654321'], $filters->coatColors);
    }
}
