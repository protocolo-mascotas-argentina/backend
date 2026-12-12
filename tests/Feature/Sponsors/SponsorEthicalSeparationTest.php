<?php

namespace Tests\Feature\Sponsors;

use App\Contracts\ResolvesZoneSponsor;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Process\PetCompare\PetCompare;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorSelector;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

/**
 * Sponsorship pays for the platform; it never buys a place in a search result.
 */
#[CoversClass(SponsorSelector::class)]
class SponsorEthicalSeparationTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    private function lostPetIn(string $city): LostPet
    {
        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create([
                'zone' => '',
                'city' => $city,
                'state' => 'Buenos Aires',
            ])->id,
        ]);
    }

    public function test_matching_scores_are_identical_with_and_without_sponsorship(): void
    {
        $zone = $this->zone('Berazategui');
        $left = Pet::factory()->create();
        $right = Pet::factory()->create();
        $compare = app(PetCompare::class);

        $before = $compare->getScore($left, $right, 1.0, 10.0);

        $this->sponsorship($zone);

        $this->assertSame($before, $compare->getScore($left, $right, 1.0, 10.0));
    }

    public function test_listing_order_is_identical_with_and_without_sponsorship(): void
    {
        $zone = $this->zone('Berazategui');

        foreach (range(1, 3) as $ignored) {
            $this->lostPetIn('Berazategui');
        }

        $before = $this->post(route('api.listing.lost.fetch'), ['pet_species' => 'dog'])->json();

        $this->sponsorship($zone, PlacementCatalog::ZONE_PAGE_INLINE);

        $this->assertSame($before, $this->post(route('api.listing.lost.fetch'), ['pet_species' => 'dog'])->json());
    }

    public function test_a_report_page_never_queries_sponsorship_tables_when_no_zone_matches(): void
    {
        $this->sponsorship($this->zone('Berazategui'));
        $post = $this->lostPetIn('Rosario');

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->get(route('pet.profile', $post->petable_id))->assertOk();

        $sponsorQueries = array_filter(
            $queries,
            fn (string $sql): bool => str_contains($sql, 'sponsor_contracts') || str_contains($sql, 'sponsor_creatives')
        );

        $this->assertSame([], array_values($sponsorQueries));
    }

    public function test_the_report_page_works_when_sponsor_selection_blows_up(): void
    {
        $zone = $this->zone('Berazategui');
        $this->sponsorship($zone);
        $post = $this->lostPetIn('Berazategui');

        $this->mock(ResolvesZoneSponsor::class, function ($mock): void {
            $mock->shouldReceive('resolve')->andReturnNull();
        });

        $this->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertDontSee('Patrocinador de esta zona');
    }
}
