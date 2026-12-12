<?php

namespace Tests\Feature\Admin;

use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\Reporting\PetReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetReportService::class)]
class PetReportReunitedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
    }

    public function test_report_lists_a_reunion_that_has_no_lost_post(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('system');

        ReunitedPet::factory()->create([
            'pet_name' => 'Firulais',
            'lost_id' => null,
            'reported_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index', ['type' => 'reunited', 'preset' => 'today']))
            ->assertOk()
            ->assertSee('Reencuentro: Firulais')
            ->assertViewHas('pets', fn ($pets) => $pets->count() === 1 && $pets->first()['post_id'] === null);
    }
}
