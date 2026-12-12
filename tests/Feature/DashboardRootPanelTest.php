<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Order;
use App\Models\PetComparison;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Dashboard\RootPanel;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(RootPanel::class)]
class DashboardRootPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'root']);
        Permission::create(['name' => 'manage orders']);
    }

    protected function root(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('root');
        $user->givePermissionTo('manage orders');

        return $user;
    }

    protected function failJob(string $displayName, string $queue = 'default', ?string $failedAt = null): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => fake()->uuid(),
            'connection' => 'database',
            'queue' => $queue,
            'payload' => json_encode(['displayName' => $displayName]),
            'exception' => 'boom',
            'failed_at' => $failedAt ?? now(),
        ]);
    }

    public function test_stats_report_active_posts_new_users_reunions_and_failures(): void
    {
        $user = $this->root();

        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->create(['status' => PostStatus::EXPIRED->value]);

        ReunitedPet::factory()->create(['reunited_at' => now()]);
        ReunitedPet::factory()->create(['reunited_at' => now()->subMonths(2)]);

        $this->failJob('App\\Jobs\\ProcessFormSubmissionJob');

        $stats = collect($this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('stats'))->keyBy('label');

        $this->assertSame('4', $stats['Publicaciones activas']['value']);
        $this->assertSame('1', $stats['Reencuentros del mes']['value']);
        $this->assertSame('1', $stats['Trabajos fallidos']['value']);
    }

    public function test_new_users_counts_only_the_last_seven_days(): void
    {
        $user = $this->root();

        // Post factories create users of their own, so measure against a baseline.
        $baseline = User::query()->where('created_at', '>=', now()->subDays(7))->count();

        User::factory()->count(2)->create(['created_at' => now()->subDays(2)]);
        User::factory()->create(['created_at' => now()->subMonths(2)]);

        $stats = collect($this->actingAs($user)->get(route('dashboard'))->viewData('stats'))->keyBy('label');

        $this->assertSame((string) ($baseline + 2), $stats['Usuarios nuevos']['value']);
    }

    public function test_failed_jobs_are_listed_newest_first_with_their_display_name(): void
    {
        $user = $this->root();

        $this->failJob('App\\Jobs\\OldJob', 'low', now()->subDay()->toDateTimeString());
        $this->failJob('App\\Jobs\\FreshJob', 'default');

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $failed = $response->viewData('failedJobs');

        $this->assertCount(2, $failed);
        $this->assertSame('App\\Jobs\\FreshJob', $failed[0]['name']);
        $this->assertSame('default', $failed[0]['queue']);
        $this->assertSame('App\\Jobs\\OldJob', $failed[1]['name']);
        $this->assertSame(2, $response->viewData('failedJobsCount'));
    }

    public function test_a_job_with_an_unreadable_payload_still_renders(): void
    {
        $user = $this->root();

        DB::table('failed_jobs')->insert([
            'uuid' => fake()->uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => 'not json',
            'exception' => 'boom',
            'failed_at' => now(),
        ]);

        $failed = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('failedJobs');

        $this->assertSame('Job desconocido', $failed[0]['name']);
    }

    public function test_the_queue_backlog_is_only_reported_on_the_database_driver(): void
    {
        $user = $this->root();

        config(['queue.default' => 'sync']);
        $this->assertNull($this->actingAs($user)->get(route('dashboard'))->viewData('queueBacklog'));

        config(['queue.default' => 'database']);
        $this->assertSame(0, $this->actingAs($user)->get(route('dashboard'))->viewData('queueBacklog'));
    }

    public function test_matching_reports_the_configured_thresholds_and_todays_comparisons(): void
    {
        $user = $this->root();

        $settings = app(MatchingSettings::class);
        $settings->comparisonThreshold = 70;
        $settings->matchThreshold = 80;
        $settings->save();

        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        foreach ([90, 75] as $match) {
            PetComparison::create([
                'lost_pet_id' => $lost->id,
                'found_pet_id' => $found->id,
                'score' => $match,
                'match' => $match,
                'votes_balance' => 0,
                'version' => 1,
            ]);
        }

        $older = PetComparison::create([
            'lost_pet_id' => $lost->id,
            'found_pet_id' => $found->id,
            'score' => 95,
            'match' => 95,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $older->created_at = now()->subDays(3);
        $older->save();

        $matching = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('matching');

        $this->assertSame(70, $matching['comparisonThreshold']);
        $this->assertSame(80, $matching['matchThreshold']);
        $this->assertSame(2, $matching['comparisonsToday']);
        $this->assertSame(1, $matching['aboveThresholdToday']);
    }

    public function test_growth_covers_eight_weeks_and_scales_bars_against_the_peak(): void
    {
        $user = $this->root();

        LostPet::factory()->count(4)->create(['created_at' => now()->startOfWeek()]);
        FoundPet::factory()->count(2)->create(['created_at' => now()->startOfWeek()->subWeek()]);
        SeenPet::factory()->create(['created_at' => now()->startOfWeek()->subWeeks(20)]);

        $growth = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('growth');

        $this->assertCount(8, $growth);

        $current = $growth[7];
        $previous = $growth[6];

        $this->assertSame(4, $current['value']);
        $this->assertSame(100, $current['percentage']);
        $this->assertSame(2, $previous['value']);
        $this->assertSame(50, $previous['percentage']);

        // The 20-week-old post falls outside the window.
        $this->assertSame(6, array_sum(array_column($growth, 'value')));
    }

    public function test_pending_orders_count_both_waiting_states(): void
    {
        $user = $this->root();

        Order::factory()->create(['status' => OrderStatus::Pending->value]);
        Order::factory()->create(['status' => OrderStatus::TransferPending->value]);
        Order::factory()->create(['status' => OrderStatus::Paid->value]);

        $this->assertSame(2, $this->actingAs($user)->get(route('dashboard'))->viewData('pendingOrders'));
    }

    public function test_the_panel_renders_on_an_empty_platform(): void
    {
        $user = $this->root();

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame([], $response->viewData('failedJobs'));
        $this->assertSame(0, $response->viewData('failedJobsCount'));
        $this->assertSame(0, $response->viewData('pendingOrders'));
        $this->assertCount(8, $response->viewData('growth'));
    }
}
