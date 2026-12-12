<?php

namespace Tests\Feature\Sponsors;

use App\Http\Controllers\Admin\AdminSponsorContractsController;
use App\Http\Controllers\Admin\AdminSponsorCreativesController;
use App\Http\Controllers\Admin\AdminSponsorReportsController;
use App\Http\Controllers\Admin\AdminSponsorsController;
use App\Http\Controllers\Admin\AdminZonesController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

/**
 * Every sponsorship screen an administrator can reach with a parameter, which
 * the parameterless admin smoke test cannot cover.
 */
#[CoversClass(AdminSponsorsController::class)]
#[CoversClass(AdminSponsorContractsController::class)]
#[CoversClass(AdminSponsorCreativesController::class)]
#[CoversClass(AdminSponsorReportsController::class)]
#[CoversClass(AdminZonesController::class)]
class AdminSponsorScreensTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    public function test_every_sponsorship_screen_renders(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('manage sponsors');
        Permission::findOrCreate('view sponsors');
        $user->givePermissionTo(['manage sponsors', 'view sponsors']);

        $zone = $this->zone();
        $contract = $this->sponsorship($zone);
        $sponsor = $contract->sponsor;
        $creative = $contract->creatives()->first();

        $urls = [
            route('admin.sponsors.index'),
            route('admin.sponsors.index', ['ending_soon' => 1, 'zone' => $zone->id, 'search' => 'Vet']),
            route('admin.sponsors.create'),
            route('admin.sponsors.show', $sponsor),
            route('admin.sponsors.edit', $sponsor),
            route('admin.sponsors.contracts.create', $sponsor),
            route('admin.sponsors.contracts.edit', $contract),
            route('admin.sponsors.creatives.create', $contract),
            route('admin.sponsors.creatives.edit', $creative),
            route('admin.sponsors.reports.index'),
            route('admin.zones.index'),
            route('admin.zones.create'),
            route('admin.zones.edit', $zone),
        ];

        $failures = [];

        foreach ($urls as $url) {
            $status = $this->actingAs($user)->get($url)->getStatusCode();

            if ($status !== 200) {
                $failures[] = "{$url} => {$status}";
            }
        }

        $this->assertSame([], $failures, 'Pantallas de patrocinio rotas: '.implode(', ', $failures));
    }
}
