<?php

namespace Tests\Feature\MobileApp;

use App\Console\Commands\RollupAppStats;
use App\Console\Commands\RotateAppStatsSalt;
use App\Http\Controllers\Admin\AppStatsController as AdminAppStatsController;
use App\Http\Controllers\API\V1\AppStatsController;
use App\Models\LostPet;
use App\Models\User;
use App\Services\MobileApp\AppStats;
use App\Services\MobileApp\AppStatsDashboard;
use App\Settings\MobileAppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Daily usage reports from the phone app (mm-mobile docs/stats.md): stored
 * once per stats ID and day, case hashes as the app makes them, suspect
 * floods kept apart, raw rows summed into weeks after 13 months.
 */
#[CoversClass(AppStatsController::class)]
#[CoversClass(AppStats::class)]
#[CoversClass(AppStatsDashboard::class)]
#[CoversClass(AdminAppStatsController::class)]
#[CoversClass(RotateAppStatsSalt::class)]
#[CoversClass(RollupAppStats::class)]
class AppStatsTest extends TestCase
{
    use RefreshDatabase;

    private const string SALT = 'AAECAwQFBgcICQoLDA0ODxAREhMUFRYXGBkaGxwdHh8';

    private const string ID = 'AAAAAAAAAAAAAAAAAAAAAA';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00'));
        $s = app(MobileAppSettings::class);
        $s->acceptStats = true;
        $s->statsSalt = self::SALT;
        $s->statsSaltId = '2026';
        $s->statsPreviousSaltId = '';
        $s->save();
    }

    /** @return array<string, mixed> */
    private function report(string $day, array $over = []): array
    {
        return array_replace_recursive([
            'd' => $day,
            'v' => '0.2.0',
            'g' => ['p' => 'Córdoba', 'c' => '6ky7', 's' => 'derived'],
            'u' => ['open' => 1, 'pwa' => 1, 'os' => 'android', 'notif' => 'granted'],
            'n' => ['sync' => ['qr' => 1, 'rtc' => 2, 'file' => 0, 'link' => 0], 'peers' => 2, 'contacts' => 4, 'att' => 0, 'met' => 1, 'pub' => 0],
            'c' => ['held' => ['peer' => ['L' => 3], 'mm' => ['F' => 2]], 'created' => ['S' => 1], 'received' => 2, 'sent' => 5, 'reunited' => 0, 'closed' => 0, 'imported' => 0],
            'e' => ['votes' => 1, 'knocksOut' => 0, 'knocksIn' => 0, 'followed' => 3, 'volunteer' => 1, 'family' => 0, 'keeper' => 0, 'matches' => 2],
            'a' => [['YPS7JyW46tc', 'mm', 'L', 'rtc'], ['WeowKqmMwFg', 'peer', 'F', 'qr'], ['bad', 'peer', 'F', 'qr']],
            'w' => [['YPS7JyW46tc', 'mm', 'L'], ['WeowKqmMwFg', 'peer', 'F']],
        ], $over);
    }

    private function send(array $reports, string $id = self::ID, string $salt = '2026'): TestResponse
    {
        return $this->postJson(route('api.v1.app-stats.reports.store'), ['id' => $id, 'salt' => $salt, 'reports' => $reports]);
    }

    public function test_the_config_tells_the_app_and_off_refuses(): void
    {
        $this->getJson(route('api.v1.app-cases.config'))->assertOk()->assertJsonPath('stats', true)->assertJsonPath('stats_salt.id', '2026')->assertJsonPath('stats_salt.s', self::SALT);

        $s = app(MobileAppSettings::class);
        $s->acceptStats = false;
        $s->save();
        $this->send([$this->report('2026-12-09')])->assertStatus(503);
        $this->assertDatabaseCount('app_stat_reports', 0);
    }

    public function test_hashes_match_the_app(): void
    {
        $this->assertSame('YPS7JyW46tc', AppStats::hashId(self::SALT, 'mm:4242'));
        $this->assertSame('WeowKqmMwFg', AppStats::hashId(self::SALT, '01JA0000000000000000000000'));
    }

    public function test_stores_a_day_once_with_its_cases(): void
    {
        $this->send([$this->report('2026-12-09')])->assertOk()->assertJson(['done' => ['2026-12-09'], 'stored' => 1]);
        $this->send([$this->report('2026-12-09', ['v' => '9.9.9'])])->assertOk()->assertJson(['done' => ['2026-12-09'], 'stored' => 0]);

        $row = DB::table('app_stat_reports')->first();
        $this->assertSame('0.2.0', $row->version);
        $this->assertSame('2026-W50', $row->week);
        $this->assertSame('Córdoba', $row->province);
        $this->assertSame(5, (int) $row->held);
        $this->assertSame(3, (int) $row->syncs_qr + (int) $row->syncs_rtc);
        $this->assertTrue((bool) $row->first);
        $this->assertDatabaseCount('app_stat_arrivals', 2); // the malformed one is skipped
        $this->assertDatabaseCount('app_stat_holdings', 2);
        $this->assertDatabaseHas('app_stat_arrivals', ['case_hash' => 'YPS7JyW46tc', 'how' => 'rtc', 'salt_id' => '2026']);
    }

    public function test_days_too_old_or_ahead_are_refused_for_good(): void
    {
        $this->send([$this->report('2026-10-01'), $this->report('2026-12-20'), $this->report('2026-12-10')])
            ->assertOk()->assertJson(['done' => ['2026-10-01', '2026-12-20', '2026-12-10'], 'stored' => 1]);
    }

    public function test_a_stale_salt_is_refused_and_last_years_taken_in_january(): void
    {
        $this->send([$this->report('2026-12-09')], salt: '2025')->assertStatus(409);

        $this->artisan(RotateAppStatsSalt::class)->assertSuccessful(); // already this year's
        $this->assertSame(self::SALT, app(MobileAppSettings::class)->refresh()->statsSalt);

        Carbon::setTestNow(Carbon::parse('2027-01-01 00:05:00'));
        $this->artisan(RotateAppStatsSalt::class)->assertSuccessful();
        $s = app(MobileAppSettings::class)->refresh();
        $this->assertSame('2027', $s->statsSaltId);
        $this->assertSame('2026', $s->statsPreviousSaltId);
        $this->assertNotSame(self::SALT, $s->statsSalt);
        $this->send([$this->report('2026-12-31')], salt: '2026')->assertOk();

        Carbon::setTestNow(Carbon::parse('2027-02-01 12:00:00'));
        $this->send([$this->report('2027-01-31')], salt: '2026')->assertStatus(409);
    }

    public function test_a_flood_of_new_ids_from_one_address_is_kept_apart(): void
    {
        for ($i = 0; $i <= AppStats::NEW_PER_IP; $i++) {
            $this->send([$this->report('2026-12-09')], id: str_pad((string) $i, 22, 'A', STR_PAD_LEFT))->assertOk();
        }
        $this->assertSame(1, DB::table('app_stat_reports')->where('suspect', true)->count());
        $this->assertSame(AppStats::NEW_PER_IP, app(AppStatsDashboard::class)->growth(60, false)['wau']);
    }

    public function test_bad_reports_are_rejected(): void
    {
        $this->send([$this->report('2026-12-09', ['u' => ['os' => 'windows-phone']])])->assertUnprocessable();
        $this->postJson(route('api.v1.app-stats.reports.store'), ['id' => 'short', 'salt' => '2026', 'reports' => [$this->report('2026-12-09')]])->assertUnprocessable();
    }

    public function test_the_dashboard_shows_growth_spread_and_the_map_to_staff_only(): void
    {
        // Ten phones get the same case, one a day.
        for ($i = 0; $i < 10; $i++) {
            $this->send([$this->report(Carbon::parse('2026-11-30')->addDays($i)->toDateString())], id: str_pad((string) $i, 22, 'B', STR_PAD_LEFT))->assertOk();
        }
        $dash = app(AppStatsDashboard::class);
        $spread = $dash->spread(12, false);
        $this->assertSame(9, $spread['toTen']);
        $this->assertSame(3, $spread['top'][0]['phones']); // held in the latest week (2026-W50) by the last three
        $this->assertSame(['2–4' => 2], array_filter($spread['buckets']));
        $this->assertSame('Córdoba', $dash->map(null, false)['provinces'][0]['province']);
        $this->assertSame(7, $dash->growth(60, true)['wau']); // met counts as trusted
        $this->assertSame(10, $dash->growth(60, false)['mau']);

        $admin = User::factory()->create();
        Permission::findOrCreate('system');
        $admin->givePermissionTo('system');
        $this->actingAs(User::factory()->create())->get(route('admin.mobile-app.stats'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.mobile-app.stats'))->assertOk()->assertSee('Difusión de casos')->assertSee('Córdoba');
    }

    public function test_old_rows_are_summed_into_weeks(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-10-01 12:00:00'));
        $this->send([$this->report('2025-09-30')])->assertOk();
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00'));
        $this->send([$this->report('2026-12-09')], id: str_pad('1', 22, 'C'))->assertOk();

        $this->artisan(RollupAppStats::class)->assertSuccessful();

        $this->assertDatabaseCount('app_stat_reports', 1);
        $this->assertDatabaseHas('app_stat_weekly', ['week' => '2025-W40', 'province' => 'Córdoba', 'metric' => 'phones', 'value' => 1]);
        $this->assertDatabaseHas('app_stat_weekly', ['week' => '2025-W40', 'province' => 'Córdoba', 'metric' => 'cases_moving', 'value' => 2]);
        $this->assertSame(0, DB::table('app_stat_arrivals')->where('day', '<', '2026-01-01')->count());
    }

    private function hold(string $hash, string $week, int $phones, bool $suspect = false, string $prefix = 'P'): void
    {
        for ($i = 0; $i < $phones; $i++) {
            $id = str_pad($prefix.$i, 22, 'x');
            $base = ['salt_id' => '2026', 'case_hash' => $hash, 'src' => 'peer', 'kind' => 'L', 'stats_id' => $id, 'province' => null, 'cell' => null, 'suspect' => $suspect];
            DB::table('app_stat_holdings')->insertOrIgnore($base + ['week' => $week]);
            DB::table('app_stat_arrivals')->insertOrIgnore($base + ['how' => 'rtc', 'day' => '2026-11-20', 'week' => '2026-W47']);
        }
    }

    public function test_reach_counts_last_weeks_phones_and_hides_small_ones(): void
    {
        $this->hold('WeowKqmMwFg', '2026-W49', 5);
        $this->hold('WeowKqmMwFg', '2026-W48', 2, prefix: 'Q');
        $this->hold('WeowKqmMwFg', '2026-W50', 9, prefix: 'R'); // this week: not complete, not counted
        $this->hold('WeowKqmMwFg', '2026-W49', 4, suspect: true, prefix: 'S');
        $this->hold('YPS7JyW46tc', '2026-W49', 2);

        $this->postJson(route('api.v1.app-stats.reach'), ['salt' => '2026', 'h' => ['WeowKqmMwFg', 'YPS7JyW46tc', 'AAAAAAAAAAA']])
            ->assertOk()
            ->assertExactJson(['week' => '2026-W49', 'reach' => [
                'WeowKqmMwFg' => ['now' => 5, 'prev' => 2, 'ever' => 16],
                'YPS7JyW46tc' => null,
                'AAAAAAAAAAA' => null,
            ]]);
    }

    public function test_reach_refuses_when_off_stale_salt_or_bad_hashes(): void
    {
        $this->postJson(route('api.v1.app-stats.reach'), ['salt' => '2025', 'h' => ['WeowKqmMwFg']])->assertStatus(409);
        $this->postJson(route('api.v1.app-stats.reach'), ['salt' => '2026', 'h' => ['bad']])->assertUnprocessable();
        $this->postJson(route('api.v1.app-stats.reach'), ['salt' => '2026', 'h' => array_fill(0, 51, 'WeowKqmMwFg')])->assertUnprocessable();

        $s = app(MobileAppSettings::class);
        $s->acceptStats = false;
        $s->save();
        $this->postJson(route('api.v1.app-stats.reach'), ['salt' => '2026', 'h' => ['WeowKqmMwFg']])->assertStatus(503);
    }

    public function test_a_post_counts_each_phone_once_across_its_case_ids(): void
    {
        $post = LostPet::factory()->create();
        $mm = AppStats::hashId(self::SALT, 'mm:'.$post->petable_id);
        $this->hold($mm, '2026-W49', 3);
        $this->hold($mm, '2026-W49', 1, prefix: 'T');

        $this->assertSame(['now' => 4, 'prev' => null, 'ever' => 4], app(AppStats::class)->reachOfPost($post));

        $s = app(MobileAppSettings::class);
        $s->acceptStats = false;
        $s->save();
        $this->assertNull(app(AppStats::class)->reachOfPost($post));
    }
}
