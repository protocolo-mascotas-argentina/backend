<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MailgunUsageController;
use App\Models\User;
use App\Services\Mailgun\MailgunUsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MailgunUsageController::class)]
#[CoversClass(MailgunUsageService::class)]
class AdminMailgunUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('system');
        Cache::flush();

        config([
            'services.mailgun.domain' => 'test.mailgun.org',
            'services.mailgun.secret' => 'test-secret-key',
            'services.mailgun.endpoint' => 'api.mailgun.net',
        ]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    private function fakeMailgun(int $limit = 10000, int $current = 2500, int $sentPerDay = 40): void
    {
        Http::fake([
            'https://api.mailgun.net/v5/accounts/limit/custom/monthly*' => Http::response([
                'limit' => $limit,
                'current' => $current,
                'period' => 'm',
            ], 200),
            'https://api.mailgun.net/v3/test.mailgun.org/stats/total*' => Http::response([
                'stats' => [
                    ['time' => 'Mon, 01 Jun 2026 00:00:00 UTC', 'accepted' => ['incoming' => 3, 'outgoing' => $sentPerDay, 'total' => $sentPerDay + 3]],
                    ['time' => 'Tue, 02 Jun 2026 00:00:00 UTC', 'accepted' => ['incoming' => 1, 'outgoing' => $sentPerDay, 'total' => $sentPerDay + 1]],
                ],
            ], 200),
        ]);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('admin.mailgun-usage.index'))->assertRedirect();
    }

    public function test_user_without_system_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.mailgun-usage.index'))
            ->assertForbidden();
    }

    public function test_index_shows_limit_sent_and_remaining(): void
    {
        $this->fakeMailgun();

        $response = $this->actingAs($this->admin())->get(route('admin.mailgun-usage.index'));

        $response->assertOk();
        $response->assertViewHas('monthlyLimit', [
            'limit' => 10000,
            'current' => 2500,
            'remaining' => 7500,
            'percent' => 25.0,
            'period' => 'm',
        ]);
        $response->assertViewHas('sentInRange', 80);
        $response->assertSee('7,500');
    }

    public function test_range_filter_changes_the_window(): void
    {
        $this->fakeMailgun();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.mailgun-usage.index', ['range' => 90]));

        $response->assertOk();
        $response->assertViewHas('range', '90');
        $response->assertViewHas('start', fn ($start) => $start->isSameDay(now()->subDays(90)));
    }

    public function test_invalid_range_falls_back_to_current_month(): void
    {
        $this->fakeMailgun();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.mailgun-usage.index', ['range' => 'bogus']));

        $response->assertOk();
        $response->assertViewHas('range', 'month');
        $response->assertViewHas('start', fn ($start) => $start->equalTo(now()->startOfMonth()));
    }

    public function test_missing_custom_limit_is_handled(): void
    {
        Http::fake([
            'https://api.mailgun.net/v5/accounts/limit/custom/monthly*' => Http::response([
                'message' => 'Custom limit not found',
            ], 404),
            'https://api.mailgun.net/v3/test.mailgun.org/stats/total*' => Http::response(['stats' => []], 200),
        ]);

        $response = $this->actingAs($this->admin())->get(route('admin.mailgun-usage.index'));

        $response->assertOk();
        $response->assertViewHas('monthlyLimit', null);
        $response->assertViewHas('sentInRange', 0);
        $response->assertSee('no tiene un límite mensual personalizado', false);
    }

    public function test_unconfigured_mailgun_skips_api_calls(): void
    {
        config(['services.mailgun.secret' => null]);
        Http::fake();

        $response = $this->actingAs($this->admin())->get(route('admin.mailgun-usage.index'));

        $response->assertOk();
        $response->assertViewHas('configured', false);
        $response->assertViewHas('monthlyLimit', null);
        $response->assertViewHas('sentInRange', null);
        Http::assertNothingSent();
    }

    public function test_results_are_cached(): void
    {
        $this->fakeMailgun();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.mailgun-usage.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.mailgun-usage.index'))->assertOk();

        Http::assertSentCount(2);
    }

    public function test_results_stay_cached_across_seconds(): void
    {
        $this->travelTo(now()->setTime(10, 0, 0));
        $this->fakeMailgun();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.mailgun-usage.index'))->assertOk();
        $this->travel(5)->seconds();
        $this->actingAs($admin)->get(route('admin.mailgun-usage.index'))->assertOk();

        Http::assertSentCount(2);
    }
}
