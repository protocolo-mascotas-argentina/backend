<?php

namespace Tests\Feature\Sponsors;

use App\Http\Controllers\SponsorRedirectController;
use App\Models\SponsorContract;
use App\Models\SponsorDailyMetric;
use App\Services\Sponsors\PlacementCatalog;
use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(SponsorRedirectController::class)]
class SponsorRedirectTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $extra
     */
    private function outUrl(SponsorContract $contract, int $zoneId, array $extra = []): string
    {
        return route('sponsors.out', array_merge([
            'sponsor' => $contract->sponsor->slug,
            'contract' => $contract->id,
            'zone' => $zoneId,
            'placement' => PlacementCatalog::REPORT_DETAIL_FOOTER,
        ], $extra));
    }

    public function test_it_redirects_to_the_approved_destination(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);
        $creative = $contract->creatives()->first();

        $this->get($this->outUrl($contract, $zone->id))
            ->assertStatus(302)
            ->assertRedirect($creative->destination_url);
    }

    public function test_a_destination_supplied_in_the_query_string_is_ignored(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);
        $creative = $contract->creatives()->first();

        $this->get($this->outUrl($contract, $zone->id, ['destination' => 'https://evil.example', 'url' => 'https://evil.example']))
            ->assertRedirect($creative->destination_url);
    }

    public function test_it_records_one_click(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $this->get($this->outUrl($contract, $zone->id));

        $metric = SponsorDailyMetric::query()->where('contract_id', $contract->id)->first();

        $this->assertNotNull($metric);
        $this->assertSame(1, $metric->clicks);
        $this->assertSame(0, $metric->impressions);
    }

    public function test_an_ineligible_combination_is_rejected(): void
    {
        $zone = $this->zone();
        $otherZone = $this->zone('Hudson');
        $contract = $this->sponsorship($zone);

        $this->get($this->outUrl($contract, $otherZone->id))->assertNotFound();
        $this->get($this->outUrl($contract, $zone->id, ['placement' => PlacementCatalog::ZONE_PAGE_INLINE]))->assertNotFound();
    }

    public function test_a_suspended_contract_stops_redirecting(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $contract->update(['status' => SponsorContractStatus::Suspended]);

        $this->get($this->outUrl($contract, $zone->id))->assertNotFound();
    }

    public function test_the_request_must_carry_the_full_context(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $this->get(route('sponsors.out', ['sponsor' => $contract->sponsor->slug]))
            ->assertSessionHasErrors(['contract', 'zone', 'placement']);
    }
}
