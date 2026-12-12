<?php

namespace Tests\Feature\Sponsors;

use App\Contracts\ResolvesZoneSponsor;
use App\Http\Controllers\Admin\AdminSponsorContractsController;
use App\Http\Controllers\Admin\AdminSponsorCreativesController;
use App\Http\Controllers\Admin\AdminSponsorReportsController;
use App\Http\Controllers\Admin\AdminSponsorsController;
use App\Http\Controllers\Admin\AdminZonesController;
use App\Models\Sponsor;
use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Models\User;
use App\Models\Zone;
use App\Services\Sponsors\ContractLifecycle;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorMetrics;
use App\Utils\Enums\SponsorCategory;
use App\Utils\Enums\SponsorContractStatus;
use App\Utils\Enums\SponsorCreativeStatus;
use App\Utils\Enums\SponsorStatus;
use App\Utils\Enums\SponsorVerificationStatus;
use App\Utils\Enums\ZoneType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(AdminSponsorsController::class)]
#[CoversClass(AdminSponsorContractsController::class)]
#[CoversClass(AdminSponsorCreativesController::class)]
#[CoversClass(AdminSponsorReportsController::class)]
#[CoversClass(AdminZonesController::class)]
#[CoversClass(ContractLifecycle::class)]
class AdminSponsorManagementTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('manage sponsors');
        Permission::findOrCreate('view sponsors');
        $user->givePermissionTo(['manage sponsors', 'view sponsors']);

        return $user;
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('view sponsors');
        $user->givePermissionTo('view sponsors');

        return $user;
    }

    public function test_a_user_without_permission_cannot_reach_the_sponsor_screens(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('admin.sponsors.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.zones.index'))->assertForbidden();
    }

    public function test_a_moderator_can_look_but_not_edit(): void
    {
        $sponsor = Sponsor::factory()->create();

        $this->actingAs($this->moderator())->get(route('admin.sponsors.index'))->assertOk();
        $this->actingAs($this->moderator())->get(route('admin.sponsors.edit', $sponsor))->assertForbidden();
        $this->actingAs($this->moderator())->post(route('admin.sponsors.verify', $sponsor))->assertForbidden();
    }

    public function test_an_administrator_creates_and_verifies_a_sponsor(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.sponsors.store'), [
            'name' => 'Veterinaria El Pato',
            'category' => SponsorCategory::Veterinary->value,
            'description' => 'Atención veterinaria del barrio.',
            'website_url' => 'https://veterinariaelpato.com.ar',
            'whatsapp_url' => 'https://wa.me/5491100000000',
            'contact_name' => 'Ana',
            'contact_email' => 'ana@veterinariaelpato.com.ar',
            'status' => SponsorStatus::Active->value,
        ]);

        $sponsor = Sponsor::query()->where('name', 'Veterinaria El Pato')->firstOrFail();

        $response->assertRedirect(route('admin.sponsors.show', $sponsor));
        $this->assertSame(SponsorVerificationStatus::Pending, $sponsor->verification_status);

        $this->actingAs($this->admin())->post(route('admin.sponsors.verify', $sponsor))->assertRedirect();

        $this->assertTrue($sponsor->fresh()->isVerified());
    }

    public function test_an_unsafe_destination_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.store'), [
                'name' => 'Marca dudosa',
                'category' => SponsorCategory::Brand->value,
                'website_url' => 'javascript:alert(1)',
                'contact_name' => 'Ana',
                'contact_email' => 'ana@example.com',
                'status' => SponsorStatus::Draft->value,
            ])
            ->assertSessionHasErrors('website_url');
    }

    public function test_suspending_a_sponsor_stops_its_sponsorships_immediately(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.suspend', $contract->sponsor), ['suspension_reason' => 'Contenido en revisión'])
            ->assertRedirect();

        $this->assertNull(
            app(ResolvesZoneSponsor::class)->resolve($zone, PlacementCatalog::REPORT_DETAIL_FOOTER)
        );
        $this->assertSame(SponsorContractStatus::Active, $contract->fresh()->status);
    }

    public function test_a_contract_cannot_be_activated_without_an_approved_creative(): void
    {
        $zone = $this->zone();
        $sponsor = Sponsor::factory()->servable()->create();

        $contract = SponsorContract::factory()->create([
            'sponsor_id' => $sponsor->id,
            'status' => SponsorContractStatus::Draft,
        ]);
        $contract->zones()->attach($zone->id);
        $contract->placements()->create(['placement_code' => PlacementCatalog::REPORT_DETAIL_FOOTER]);

        $this->actingAs($this->admin())
            ->from(route('admin.sponsors.contracts.edit', $contract))
            ->post(route('admin.sponsors.contracts.activate', $contract))
            ->assertSessionHasErrorsIn('default', ['status']);

        $this->assertSame(SponsorContractStatus::Draft, $contract->fresh()->status);
        $this->assertContains(
            'Seleccioná al menos una pieza aprobada.',
            app(ContractLifecycle::class)->activationProblems($contract->fresh())
        );
    }

    public function test_a_complete_contract_activates(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone, contractAttributes: ['status' => SponsorContractStatus::Draft]);

        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.contracts.activate', $contract))
            ->assertRedirect();

        $this->assertSame(SponsorContractStatus::Active, $contract->fresh()->status);
    }

    public function test_a_contract_starting_later_is_scheduled_instead(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone, contractAttributes: [
            'status' => SponsorContractStatus::Draft,
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addMonths(2),
        ]);

        $this->actingAs($this->admin())->post(route('admin.sponsors.contracts.activate', $contract));

        $this->assertSame(SponsorContractStatus::Scheduled, $contract->fresh()->status);
    }

    public function test_cancelling_a_contract_is_final(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $this->actingAs($this->admin())->post(route('admin.sponsors.contracts.cancel', $contract));
        $this->assertSame(SponsorContractStatus::Cancelled, $contract->fresh()->status);

        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.contracts.activate', $contract))
            ->assertSessionHasErrorsIn('default', ['status']);

        $this->assertSame(SponsorContractStatus::Cancelled, $contract->fresh()->status);
    }

    public function test_an_overlapping_contract_needs_a_recorded_reason(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $payload = [
            'reference' => 'MM-OVERLAP',
            'package_code' => 'zone_supporter',
            'starts_at' => now()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addMonth()->format('Y-m-d\TH:i'),
            'zones' => [$zone->id],
            'placements' => [PlacementCatalog::REPORT_DETAIL_FOOTER],
        ];

        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.contracts.store', $contract->sponsor), $payload)
            ->assertSessionHasErrors('overlap_reason');

        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.contracts.store', $contract->sponsor), $payload + ['overlap_reason' => 'Campaña acordada'])
            ->assertRedirect(route('admin.sponsors.show', $contract->sponsor));
    }

    public function test_editing_an_approved_creative_sends_it_back_to_review(): void
    {
        Storage::fake('public');

        $zone = $this->zone();
        $contract = $this->sponsorship($zone);
        $creative = $contract->creatives()->first();

        $this->actingAs($this->admin())
            ->put(route('admin.sponsors.creatives.update', $creative), [
                'name' => $creative->name,
                'message' => 'Un mensaje nuevo para la comunidad del barrio.',
                'destination_url' => 'https://veterinariaelpato.com.ar/turnos',
            ])
            ->assertRedirect();

        $this->assertSame(SponsorCreativeStatus::PendingReview, $creative->fresh()->status);
        $this->assertNull($creative->fresh()->approved_at);
    }

    public function test_a_creative_upload_is_stored_and_needs_approval(): void
    {
        Storage::fake('public');

        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        $this->actingAs($this->admin())
            ->post(route('admin.sponsors.creatives.store', $contract), [
                'name' => 'Pieza verano',
                'message' => 'Acompañamos las búsquedas del barrio.',
                'destination_url' => 'https://veterinariaelpato.com.ar',
                'logo' => UploadedFile::fake()->image('logo.png', 400, 200),
            ])
            ->assertRedirect(route('admin.sponsors.contracts.edit', $contract));

        $creative = SponsorCreative::query()->where('name', 'Pieza verano')->firstOrFail();

        $this->assertSame(SponsorCreativeStatus::PendingReview, $creative->status);
        Storage::disk('public')->assertExists($creative->logo_path);

        $this->actingAs($this->admin())->post(route('admin.sponsors.creatives.approve', $creative));

        $this->assertTrue($creative->fresh()->isApproved());
    }

    public function test_an_administrator_creates_a_zone(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.zones.store'), [
                'name' => 'El Pato',
                'type' => ZoneType::Neighborhood->value,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.zones.index'));

        $zone = Zone::query()->where('slug', 'el-pato')->firstOrFail();

        $this->assertSame(ZoneType::Neighborhood, $zone->type);
        $this->assertTrue($zone->is_active);
    }

    public function test_the_monthly_report_exports_a_csv(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone);

        app(SponsorMetrics::class)->increment(
            $contract->sponsor_id,
            $contract->id,
            $zone->id,
            PlacementCatalog::REPORT_DETAIL_FOOTER,
            impressions: 5,
            clicks: 2,
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.sponsors.reports.export', ['month' => now()->format('Y-m')]));

        $response->assertOk();

        $csv = $response->streamedContent();

        $this->assertStringContainsString('date,sponsor,contract_reference,zone,placement,impressions,clicks', $csv);
        $this->assertStringContainsString($contract->reference.',"'.$zone->name.'",report_detail_footer,5,2', $csv);
    }
}
