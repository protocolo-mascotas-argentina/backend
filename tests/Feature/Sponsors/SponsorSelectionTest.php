<?php

namespace Tests\Feature\Sponsors;

use App\Contracts\ResolvesZoneSponsor;
use App\Models\Sponsor;
use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Models\SponsorRotationState;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorCache;
use App\Services\Sponsors\SponsorEligibility;
use App\Services\Sponsors\SponsorSelector;
use App\Utils\Enums\SponsorContractStatus;
use App\Utils\Enums\SponsorCreativeStatus;
use App\Utils\Enums\SponsorStatus;
use App\Utils\Enums\SponsorVerificationStatus;
use App\Utils\Enums\ZoneType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(SponsorSelector::class)]
#[CoversClass(SponsorEligibility::class)]
#[CoversClass(SponsorCache::class)]
class SponsorSelectionTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    private function selector(): ResolvesZoneSponsor
    {
        return app(ResolvesZoneSponsor::class);
    }

    public function test_it_serves_an_eligible_sponsorship(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $view = $this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER);

        $this->assertNotNull($view);
        $this->assertSame($contract->sponsor->name, $view->sponsorName);
        $this->assertSame($zone->id, $view->zoneId);
    }

    public function test_the_end_date_is_exclusive(): void
    {
        $zone = $this->zone();
        $this->sponsorship($zone, contractAttributes: [
            'starts_at' => now()->subMonth(),
            'ends_at' => now(),
        ]);

        $this->assertNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));
    }

    public function test_a_contract_that_has_not_started_is_not_served(): void
    {
        $zone = $this->zone();
        $this->sponsorship($zone, contractAttributes: [
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));
    }

    public function test_an_unverified_or_suspended_sponsor_is_not_served(): void
    {
        $zone = $this->zone();
        $sponsor = Sponsor::factory()->create();
        $this->sponsorship($zone, sponsor: $sponsor);

        $this->assertNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));

        $sponsor->forceFill([
            'status' => SponsorStatus::Active,
            'verification_status' => SponsorVerificationStatus::Verified,
            'verified_at' => now(),
        ])->save();

        // Verifying through the admin screens flushes the candidate cache; here
        // the model was changed directly, so the flush is done by hand.
        app(SponsorCache::class)->flush();

        $this->assertNotNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));
    }

    public function test_a_contract_without_an_approved_creative_is_not_served(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        SponsorCreative::query()->where('contract_id', $contract->id)->update([
            'status' => SponsorCreativeStatus::PendingReview,
            'approved_at' => null,
        ]);

        $this->assertNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));
    }

    public function test_a_placement_that_was_not_contracted_is_not_served(): void
    {
        $zone = $this->zone();
        $this->sponsorship($zone, PlacementCatalog::REPORT_DETAIL_FOOTER);

        $this->assertNull($this->selector()->resolve($zone, PlacementCatalog::ZONE_PAGE_INLINE));
    }

    public function test_sponsorship_is_never_inherited_from_a_parent_zone(): void
    {
        $municipality = $this->zone('Berazategui', ZoneType::Municipality);
        $neighbourhood = $this->zone('El Pato', ZoneType::Neighborhood);
        $neighbourhood->update(['parent_id' => $municipality->id]);

        $this->sponsorship($municipality);

        $this->assertNull($this->selector()->resolve($neighbourhood, PlacementCatalog::REPORT_DETAIL_FOOTER));
        $this->assertNotNull($this->selector()->resolve($municipality, PlacementCatalog::REPORT_DETAIL_FOOTER));
    }

    public function test_a_cached_candidate_list_cannot_outlive_a_suspension(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $this->assertNotNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));

        // Straight to the database: the cached candidate list is left stale on
        // purpose, so only the live re-check can stop the sponsor being served.
        SponsorContract::query()->whereKey($contract->id)->update(['status' => SponsorContractStatus::Suspended]);

        $this->assertNull($this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER));
    }

    public function test_eligible_sponsors_rotate_fairly(): void
    {
        $zone = $this->zone();

        foreach (range(1, 3) as $ignored) {
            $this->sponsorship($zone);
        }

        $served = [];

        foreach (range(1, 9) as $ignored) {
            $served[] = $this->selector()->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER)?->sponsorId;
        }

        $counts = array_count_values(array_filter($served));

        $this->assertCount(3, $counts);
        $this->assertSame([3, 3, 3], array_values($counts));
        $this->assertSame(3, SponsorRotationState::query()->where('zone_id', $zone->id)->count());
    }

    public function test_rotation_state_is_kept_per_zone_and_placement(): void
    {
        $first = $this->zone('El Pato');
        $second = $this->zone('Hudson');
        $sponsor = Sponsor::factory()->servable()->create();

        $this->sponsorship($first, sponsor: $sponsor);
        $this->sponsorship($second, sponsor: $sponsor);

        $this->selector()->resolve($first, PlacementCatalog::REPORT_DETAIL_FOOTER);

        $this->assertSame(1, SponsorRotationState::query()->where('zone_id', $first->id)->count());
        $this->assertSame(0, SponsorRotationState::query()->where('zone_id', $second->id)->count());
    }

    public function test_an_unknown_placement_serves_nothing(): void
    {
        $zone = $this->zone();
        $this->sponsorship($zone);

        $this->assertNull($this->selector()->resolve($zone, 'not_a_placement'));
    }
}
