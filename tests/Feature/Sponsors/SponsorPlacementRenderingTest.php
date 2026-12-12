<?php

namespace Tests\Feature\Sponsors;

use App\Models\Location;
use App\Models\LostPet;
use App\Models\SponsorDailyMetric;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorMetrics;
use App\View\Components\SponsorPlacement;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(SponsorPlacement::class)]
#[CoversClass(SponsorMetrics::class)]
class SponsorPlacementRenderingTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    private function lostPetIn(string $city): LostPet
    {
        return LostPet::factory()->create([
            'location_id' => Location::factory()->create([
                'zone' => '',
                'city' => $city,
                'state' => 'Buenos Aires',
            ])->id,
        ]);
    }

    public function test_a_report_page_shows_the_sponsor_of_its_zone(): void
    {
        $zone = $this->zone('Berazategui');
        $contract = $this->sponsorship($zone);
        $post = $this->lostPetIn('Berazategui');

        $response = $this->get(route('pet.profile', $post->petable_id));

        $response->assertOk();
        $response->assertSee('Patrocinador de esta zona');
        $response->assertSee($contract->sponsor->name);
        $response->assertSee('Patrocinio pago. No afecta el orden de las publicaciones ni las coincidencias.');
    }

    public function test_a_report_page_outside_any_canonical_zone_shows_no_card(): void
    {
        $this->sponsorship($this->zone('Berazategui'));
        $post = $this->lostPetIn('Rosario');

        $response = $this->get(route('pet.profile', $post->petable_id));

        $response->assertOk();
        $response->assertDontSee('Patrocinador de esta zona');
    }

    public function test_a_zone_without_inventory_leaves_no_empty_container(): void
    {
        $this->zone('Berazategui');
        $post = $this->lostPetIn('Berazategui');

        $response = $this->get(route('pet.profile', $post->petable_id));

        $response->assertOk();
        $response->assertDontSee('Patrocinador de esta zona');
    }

    public function test_rendering_the_card_records_one_impression(): void
    {
        $zone = $this->zone('Berazategui');
        $contract = $this->sponsorship($zone);
        $post = $this->lostPetIn('Berazategui');

        $this->get(route('pet.profile', $post->petable_id))->assertOk();

        $metric = SponsorDailyMetric::query()
            ->where('sponsor_id', $contract->sponsor_id)
            ->where('zone_id', $zone->id)
            ->where('placement_code', PlacementCatalog::REPORT_DETAIL_FOOTER)
            ->first();

        $this->assertNotNull($metric);
        $this->assertSame(1, $metric->impressions);
        $this->assertSame(0, $metric->clicks);
    }

    public function test_a_second_render_adds_to_the_same_daily_row(): void
    {
        $zone = $this->zone('Berazategui');
        $this->sponsorship($zone);
        $post = $this->lostPetIn('Berazategui');

        $this->get(route('pet.profile', $post->petable_id))->assertOk();
        $this->get(route('pet.profile', $post->petable_id))->assertOk();

        $this->assertSame(1, SponsorDailyMetric::query()->count());
        $this->assertSame(2, (int) SponsorDailyMetric::query()->sum('impressions'));
    }

    public function test_the_public_card_never_exposes_the_destination_or_contact_data(): void
    {
        $zone = $this->zone('Berazategui');
        $contract = $this->sponsorship($zone);
        $creative = $contract->creatives()->first();
        $post = $this->lostPetIn('Berazategui');

        $response = $this->get(route('pet.profile', $post->petable_id));

        $response->assertDontSee($creative->destination_url);
        $response->assertDontSee($contract->sponsor->contact_email);
        $response->assertSee(e(route('sponsors.out', [
            'sponsor' => $contract->sponsor->slug,
            'contract' => $contract->id,
            'zone' => $zone->id,
            'placement' => PlacementCatalog::REPORT_DETAIL_FOOTER,
        ])), escape: false);
    }

    public function test_the_page_still_renders_when_the_metrics_backend_fails(): void
    {
        $zone = $this->zone('Berazategui');
        $this->sponsorship($zone);
        $post = $this->lostPetIn('Berazategui');

        $this->mock(SponsorMetrics::class, function ($mock): void {
            $mock->shouldReceive('recordImpression')->andThrow(new \RuntimeException('metrics down'));
        });

        $this->get(route('pet.profile', $post->petable_id))->assertOk();
    }
}
