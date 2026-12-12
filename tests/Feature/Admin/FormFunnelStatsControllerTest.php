<?php

namespace Tests\Feature\Admin;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Http\Controllers\Admin\FormFunnelStatsController;
use App\Models\FormFunnelEvent;
use App\Models\User;
use App\Services\Reporting\FormFunnelStatsService;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(FormFunnelStatsController::class)]
#[CoversClass(FormFunnelStatsService::class)]
class FormFunnelStatsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_operators_see_the_funnel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.form-funnel.index'))
            ->assertForbidden();
    }

    public function test_an_empty_funnel_says_so(): void
    {
        $this->actingAs($this->operator())
            ->get(route('admin.form-funnel.index'))
            ->assertOk()
            ->assertViewHas('variants', [])
            ->assertSee('Todavía no hay formularios abiertos');
    }

    public function test_it_counts_opened_steps_reached_and_conversion(): void
    {
        $this->form(steps: ['mascota', 'lugar', 'contacto', 'fotos', 'revisar'], submitted: true);
        $this->form(steps: ['mascota', 'lugar']);
        $this->form(steps: ['mascota']);
        $this->form(steps: ['mascota', 'lugar', 'contacto', 'fotos', 'revisar'], submitted: true);

        $response = $this->actingAs($this->operator())->get(route('admin.form-funnel.index'));

        $response->assertOk()->assertSee('Formulario completo');
        $wizard = $response->viewData('variants')[0];

        $this->assertSame(FormFunnelVariant::Wizard, $wizard['variant']);
        $this->assertSame(4, $wizard['opened']);
        $this->assertSame(2, $wizard['submitted']);
        $this->assertSame(50.0, $wizard['conversion']);

        $reached = collect($wizard['steps'])->pluck('reached', 'step')->all();
        $this->assertSame(['mascota' => 4, 'lugar' => 3, 'contacto' => 2, 'fotos' => 2, 'revisar' => 2], $reached);
    }

    public function test_the_questions_that_blocked_a_step_are_ranked(): void
    {
        $this->form(steps: ['mascota'], blocked: ['mascota' => ['collar_description', 'pet_name']]);
        $this->form(steps: ['mascota'], blocked: ['mascota' => ['collar_description']]);

        $wizard = $this->actingAs($this->operator())->get(route('admin.form-funnel.index'))->viewData('variants')[0];

        $mascota = collect($wizard['steps'])->firstWhere('step', 'mascota');
        $this->assertSame([
            ['field' => 'collar_description', 'count' => 2],
            ['field' => 'pet_name', 'count' => 1],
        ], $mascota['blockers']);
    }

    public function test_the_quick_form_and_the_wizard_are_compared_side_by_side(): void
    {
        $this->form(steps: ['mascota'], submitted: true);
        $this->form(steps: ['mascota'], variant: FormFunnelVariant::Quick, submitted: true);
        $this->form(steps: ['mascota'], variant: FormFunnelVariant::Quick);

        $variants = collect($this->actingAs($this->operator())->get(route('admin.form-funnel.index'))->viewData('variants'))
            ->keyBy(fn (array $row) => $row['variant']->value);

        $this->assertSame(100.0, $variants['wizard']['conversion']);
        $this->assertSame(2, $variants['quick']['opened']);
        $this->assertSame(50.0, $variants['quick']['conversion']);
    }

    public function test_the_quick_forms_review_steps_are_counted(): void
    {
        $eventId = date('Ymd').'-LD-'.Str::random(20);
        FormFunnelEvent::factory()->forEvent($eventId)->quick()->create();
        FormFunnelEvent::factory()->forEvent($eventId)->quick()->create(['stage' => FormFunnelStage::CheckFailed]);
        FormFunnelEvent::factory()->forEvent($eventId)->quick()->create(['stage' => FormFunnelStage::SecondTry]);

        $response = $this->actingAs($this->operator())->get(route('admin.form-funnel.index'));

        $review = collect($response->viewData('variants')[0]['review'])->pluck('count', 'stage.value')->all();
        $this->assertSame(1, $review['check_failed']);
        $this->assertSame(1, $review['second_try']);
        $this->assertSame(0, $review['duplicate']);
        $response->assertSee('Cuenta y revisión');
    }

    public function test_forms_are_counted_by_the_day_they_were_opened(): void
    {
        $this->form(steps: ['mascota'], submitted: true, openedAt: now()->subDays(40));
        $this->form(steps: ['mascota'], openedAt: now()->subDays(2));

        $wizard = $this->actingAs($this->operator())
            ->get(route('admin.form-funnel.index', ['days' => 30]))
            ->viewData('variants')[0];

        $this->assertSame(1, $wizard['opened']);
        $this->assertSame(0, $wizard['submitted']);
    }

    public function test_lost_and_found_can_be_seen_apart(): void
    {
        $this->form(steps: ['mascota'], type: FormType::LOST_CAT);
        $this->form(steps: ['mascota'], type: FormType::FOUND_DOG, submitted: true);

        $found = $this->actingAs($this->operator())
            ->get(route('admin.form-funnel.index', ['kind' => 'found']))
            ->viewData('variants')[0];

        $this->assertSame(1, $found['opened']);
        $this->assertSame(1, $found['submitted']);
    }

    public function test_unknown_filters_fall_back_to_the_defaults(): void
    {
        $response = $this->actingAs($this->operator())
            ->get(route('admin.form-funnel.index', ['days' => 3, 'kind' => 'everything']));

        $response->assertOk()->assertViewHas('days', 30)->assertViewHas('kind', 'all');
    }

    /**
     * @param  list<string>  $steps
     * @param  array<string, list<string>>  $blocked
     */
    private function form(
        array $steps,
        bool $submitted = false,
        FormFunnelVariant $variant = FormFunnelVariant::Wizard,
        FormType $type = FormType::LOST_DOG,
        array $blocked = [],
        ?Carbon $openedAt = null,
    ): void {
        $openedAt ??= now()->subHour();
        $eventId = date('Ymd').'-'.$type->value.'-'.Str::random(20);
        $base = ['variant' => $variant, 'occurred_at' => $openedAt];

        FormFunnelEvent::factory()->forEvent($eventId, $type)->create($base);

        foreach ($steps as $step) {
            FormFunnelEvent::factory()->forEvent($eventId, $type)->stepReached($step)->create($base);
        }

        foreach ($blocked as $step => $fields) {
            foreach ($fields as $field) {
                FormFunnelEvent::factory()->forEvent($eventId, $type)->stepBlocked($step, $field)->create($base);
            }
        }

        if ($submitted) {
            FormFunnelEvent::factory()->forEvent($eventId, $type)->submitted()->create($base);
        }
    }

    private function operator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
