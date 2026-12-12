<?php

namespace Tests\Feature\Sponsors;

use App\Http\Controllers\ZoneController;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Zone;
use App\Services\Sponsors\PlacementCatalog;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\ZoneType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(ZoneController::class)]
class ZonePageTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    private function lostPetIn(string $city, string $neighbourhood = ''): LostPet
    {
        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create([
                'zone' => $neighbourhood,
                'city' => $city,
                'state' => 'Buenos Aires',
            ])->id,
        ]);
    }

    public function test_it_lists_the_active_reports_of_the_zone(): void
    {
        $zone = $this->zone('Berazategui', ZoneType::Municipality);
        $post = $this->lostPetIn('Berazategui');
        $this->lostPetIn('Rosario');

        $response = $this->get(route('zones.show', $zone));

        $response->assertOk();
        $response->assertSee('Mascotas en Berazategui');
        $response->assertSee(route('pet.profile', $post->petable_id), escape: false);
    }

    public function test_a_report_resolved_to_a_child_zone_is_not_listed_under_the_parent(): void
    {
        $municipality = $this->zone('Berazategui', ZoneType::Municipality);
        $neighbourhood = Zone::factory()->named('El Pato')->ofType(ZoneType::Neighborhood)
            ->create(['parent_id' => $municipality->id]);

        $post = $this->lostPetIn('Berazategui', 'El Pato');

        $this->get(route('zones.show', $municipality))
            ->assertOk()
            ->assertDontSee(route('pet.profile', $post->petable_id), escape: false);

        $this->get(route('zones.show', $neighbourhood))
            ->assertOk()
            ->assertSee(route('pet.profile', $post->petable_id), escape: false);
    }

    public function test_it_shows_the_zone_sponsor_after_the_first_group(): void
    {
        $zone = $this->zone('Berazategui', ZoneType::Municipality);
        $contract = $this->sponsorship($zone, PlacementCatalog::ZONE_PAGE_INLINE);
        $this->lostPetIn('Berazategui');

        $this->get(route('zones.show', $zone))
            ->assertOk()
            ->assertSee('Patrocinador de esta zona')
            ->assertSee($contract->sponsor->name);
    }

    public function test_an_inactive_zone_has_no_public_page(): void
    {
        $zone = Zone::factory()->named('Quilmes')->inactive()->create();

        $this->get(route('zones.show', $zone))->assertNotFound();
    }
}
