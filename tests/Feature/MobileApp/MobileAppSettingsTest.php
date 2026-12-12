<?php

namespace Tests\Feature\MobileApp;

use App\Http\Controllers\Admin\MobileAppSettingsController;
use App\Models\User;
use App\Settings\MobileAppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MobileAppSettingsController::class)]
class MobileAppSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_switch_ships_off(): void
    {
        $this->assertFalse(app(MobileAppSettings::class)->acceptSubmissions);
    }

    public function test_usage_stats_ship_off_with_a_salt(): void
    {
        $s = app(MobileAppSettings::class);
        $this->assertFalse($s->acceptStats);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $s->statsSalt);
    }

    public function test_app_sightings_ship_on(): void
    {
        $this->assertTrue(app(MobileAppSettings::class)->acceptSightings);
    }

    public function test_only_staff_switch_app_submissions_on(): void
    {
        $admin = User::factory()->create();
        Permission::findOrCreate('system');
        $admin->givePermissionTo('system');

        $this->actingAs(User::factory()->create())->get(route('admin.mobile-app.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.mobile-app.index'))->assertOk()->assertSee('Esperando el código');

        $this->actingAs($admin)
            ->put(route('admin.mobile-app.update'), ['accept_submissions' => '1'])
            ->assertRedirect(route('admin.mobile-app.index'));

        $this->assertTrue(app(MobileAppSettings::class)->refresh()->acceptSubmissions);
    }
}
