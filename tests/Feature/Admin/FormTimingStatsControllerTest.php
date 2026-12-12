<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\FormTimingStatsController;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Reporting\FormTimingStatsService;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(FormTimingStatsController::class)]
#[CoversClass(FormTimingStatsService::class)]
class FormTimingStatsControllerTest extends TestCase
{
    use RefreshDatabase;

    private const MOBILE_AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1';

    private const DESKTOP_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    public function test_the_dashboard_reports_the_median_and_the_p90(): void
    {
        foreach ([60, 120, 180, 240, 900] as $seconds) {
            $this->trackedSubmission(['fill_seconds' => $seconds]);
        }

        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index'));

        $response->assertStatus(200);
        $this->assertSame(5, $response->viewData('tracked'));
        $this->assertSame(180, $response->viewData('median'));
        $this->assertSame(900, $response->viewData('p90'));
        $this->assertSame(60, $response->viewData('fastest'));
        $this->assertSame(900, $response->viewData('slowest'));
    }

    public function test_untimed_submissions_count_towards_coverage_only(): void
    {
        $this->trackedSubmission(['fill_seconds' => 100, 'form_started_at' => now()->subHour()]);
        FormSubmission::factory()->count(3)->create(['fill_seconds' => null, 'form_started_at' => null]);

        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index'));

        $this->assertSame(4, $response->viewData('total'));
        $this->assertSame(1, $response->viewData('tracked'));
        $this->assertSame(25.0, $response->viewData('coverage'));
    }

    public function test_submissions_are_broken_down_by_form_type(): void
    {
        $this->trackedSubmission(['type' => FormType::LOST_DOG->value, 'fill_seconds' => 100]);
        $this->trackedSubmission(['type' => FormType::LOST_DOG->value, 'fill_seconds' => 300]);
        $this->trackedSubmission(['type' => FormType::FOUND_CAT->value, 'fill_seconds' => 50]);

        $byType = collect($this->actingAs($this->operator())
            ->get(route('admin.form-timing.index'))
            ->viewData('byType'));

        $this->assertSame(2, $byType->firstWhere('type', FormType::LOST_DOG->value)['count']);
        // Nearest rank: with two readings the median is the lower one.
        $this->assertSame(100, $byType->firstWhere('type', FormType::LOST_DOG->value)['median']);
        $this->assertSame('Gato encontrado', $byType->firstWhere('type', FormType::FOUND_CAT->value)['label']);
    }

    public function test_submissions_are_broken_down_by_device(): void
    {
        $this->trackedSubmission(['user_agent' => self::MOBILE_AGENT, 'fill_seconds' => 400]);
        $this->trackedSubmission(['user_agent' => self::DESKTOP_AGENT, 'fill_seconds' => 200]);
        $this->trackedSubmission(['user_agent' => null, 'fill_seconds' => 100]);

        $byDevice = collect($this->actingAs($this->operator())
            ->get(route('admin.form-timing.index'))
            ->viewData('byDevice'))
            ->keyBy('label');

        $this->assertSame(400, $byDevice['Móvil']['median']);
        $this->assertSame(200, $byDevice['Escritorio']['median']);
        $this->assertSame(1, $byDevice['Desconocido']['count']);
    }

    public function test_wizard_step_times_are_aggregated_per_step(): void
    {
        $this->trackedSubmission(['fill_seconds' => 300, 'step_seconds' => ['mascota' => 100, 'fotos' => 60]]);
        $this->trackedSubmission(['fill_seconds' => 500, 'step_seconds' => ['mascota' => 200]]);
        $this->trackedSubmission(['fill_seconds' => 120, 'step_seconds' => null]);

        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index'));

        $steps = collect($response->viewData('steps'))->keyBy('step');

        $this->assertSame(2, $response->viewData('stepSamples'));
        $this->assertSame(2, $steps['mascota']['count']);
        $this->assertSame(100, $steps['mascota']['median']);
        $this->assertSame(1, $steps['fotos']['count']);
        $this->assertSame(100.0, $steps['mascota']['share']);
    }

    public function test_submissions_older_than_the_period_are_left_out(): void
    {
        $this->trackedSubmission([
            'fill_seconds' => 100,
            'created_at' => now()->subDays(40),
            'form_started_at' => now()->subDays(40),
        ]);
        $this->trackedSubmission(['fill_seconds' => 200]);

        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index', ['days' => 7]));

        $this->assertSame(7, $response->viewData('days'));
        $this->assertSame(1, $response->viewData('tracked'));
        $this->assertSame(200, $response->viewData('median'));
    }

    public function test_the_window_never_reaches_back_further_than_the_first_measured_form(): void
    {
        $this->freezeTime();

        // Published long before the clock existed: not a coverage miss.
        FormSubmission::factory()->count(5)->create([
            'fill_seconds' => null,
            'form_started_at' => null,
            'created_at' => now()->subDays(10),
        ]);

        $this->trackedSubmission(['fill_seconds' => 120, 'form_started_at' => now()->subHour()]);

        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index', ['days' => 30]));

        $this->assertTrue($response->viewData('clamped'));
        $this->assertSame(1, $response->viewData('total'));
        $this->assertSame(1, $response->viewData('tracked'));
        $this->assertSame(100.0, $response->viewData('coverage'));
        $this->assertSame(
            now()->subHour()->toDateTimeString(),
            $response->viewData('measuringSince')->toDateTimeString()
        );
    }

    public function test_before_the_first_measured_form_nothing_is_counted(): void
    {
        FormSubmission::factory()->count(3)->create([
            'fill_seconds' => null,
            'form_started_at' => null,
        ]);

        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index'));

        $response->assertStatus(200);
        $this->assertNull($response->viewData('measuringSince'));
        $this->assertFalse($response->viewData('clamped'));
        $this->assertSame(0, $response->viewData('total'));
        $this->assertSame(0, $response->viewData('tracked'));
        $this->assertSame(0.0, $response->viewData('coverage'));
    }

    public function test_an_unsupported_period_falls_back_to_thirty_days(): void
    {
        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index', ['days' => 365]));

        $this->assertSame(30, $response->viewData('days'));
    }

    public function test_an_empty_period_renders_without_numbers(): void
    {
        $response = $this->actingAs($this->operator())->get(route('admin.form-timing.index'));

        $response->assertStatus(200);
        $this->assertNull($response->viewData('median'));
        $this->assertSame(0.0, $response->viewData('coverage'));
    }

    public function test_a_regular_user_cannot_see_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.form-timing.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function trackedSubmission(array $attributes): FormSubmission
    {
        return FormSubmission::factory()->create($attributes + [
            'form_started_at' => now()->subMinutes(5),
        ]);
    }

    private function operator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
