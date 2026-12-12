<?php

namespace Tests\Feature\Forms;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Events\FormSubmitted;
use App\Http\Controllers\FormFunnelController;
use App\Listeners\RecordFormFunnelSubmission;
use App\Models\FormFunnelEvent;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Forms\FormFunnel;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FormFunnel::class)]
#[CoversClass(FormFunnelController::class)]
#[CoversClass(RecordFormFunnelSubmission::class)]
class FormFunnelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_opening_the_lost_form_records_who_opened_which_form(): void
    {
        $eventId = $this->get(route('lost-dogs.create'))->assertOk()->viewData('eventId');

        $opened = FormFunnelEvent::query()->where('event_id', $eventId)->sole();

        $this->assertSame(FormFunnelStage::Opened, $opened->stage);
        $this->assertSame(FormType::LOST_DOG, $opened->form_type);
        $this->assertSame(FormFunnelVariant::Wizard, $opened->variant);
        $this->assertSame($this->user->id, $opened->user_id);
    }

    public function test_opening_the_found_form_records_it_as_found(): void
    {
        $eventId = $this->get(route('found-cats.create'))->assertOk()->viewData('eventId');

        $this->assertSame(FormType::FOUND_CAT, FormFunnelEvent::query()->where('event_id', $eventId)->sole()->form_type);
    }

    public function test_the_wizard_reports_to_the_funnel_on_lost_and_found_forms(): void
    {
        $this->get(route('lost-dogs.create'))->assertSee('funnel: '.Js::from(route('form-funnel.store')), false);
        $this->get(route('found-dogs.create'))->assertSee('funnel: '.Js::from(route('form-funnel.store')), false);
    }

    public function test_a_step_reached_is_recorded_against_the_opened_form(): void
    {
        $eventId = $this->get(route('lost-cats.create'))->viewData('eventId');

        $this->report($eventId, ['stage' => 'step_reached', 'step' => 'lugar'])->assertNoContent();

        $row = FormFunnelEvent::query()->where('event_id', $eventId)->where('stage', FormFunnelStage::StepReached)->sole();

        $this->assertSame('lugar', $row->step);
        $this->assertSame(FormType::LOST_CAT, $row->form_type);
        $this->assertSame($this->user->id, $row->user_id);
    }

    public function test_the_question_that_blocked_a_step_is_recorded(): void
    {
        $eventId = $this->get(route('lost-dogs.create'))->viewData('eventId');

        $this->report($eventId, ['stage' => 'step_blocked', 'step' => 'mascota', 'field' => 'collar_description'])->assertNoContent();

        $this->assertDatabaseHas('form_funnel_events', [
            'event_id' => $eventId,
            'stage' => 'step_blocked',
            'step' => 'mascota',
            'field' => 'collar_description',
        ]);
    }

    public function test_reporting_the_same_moment_twice_counts_it_once(): void
    {
        $eventId = $this->get(route('lost-dogs.create'))->viewData('eventId');

        $this->report($eventId, ['stage' => 'step_reached', 'step' => 'fotos']);
        $this->report($eventId, ['stage' => 'step_reached', 'step' => 'fotos']);

        $this->assertSame(1, FormFunnelEvent::query()->where('event_id', $eventId)->where('step', 'fotos')->count());
    }

    public function test_a_resumed_draft_needs_no_step(): void
    {
        $eventId = $this->get(route('lost-dogs.create'))->viewData('eventId');

        $this->report($eventId, ['stage' => 'resumed'])->assertNoContent();

        $this->assertDatabaseHas('form_funnel_events', ['event_id' => $eventId, 'stage' => 'resumed', 'step' => '']);
    }

    public function test_a_form_this_session_never_opened_is_ignored(): void
    {
        $someoneElses = FormFunnelEvent::factory()->create();

        $this->report($someoneElses->event_id, ['stage' => 'step_reached', 'step' => 'lugar'])->assertNoContent();

        $this->assertSame(1, FormFunnelEvent::query()->where('event_id', $someoneElses->event_id)->count());
    }

    public function test_the_browser_cannot_claim_a_form_was_opened_or_submitted(): void
    {
        $eventId = $this->get(route('lost-dogs.create'))->viewData('eventId');

        $this->report($eventId, ['stage' => 'submitted'])->assertUnprocessable();
        $this->report($eventId, ['stage' => 'opened'])->assertUnprocessable();

        $this->assertSame(1, FormFunnelEvent::query()->where('event_id', $eventId)->count());
    }

    public function test_made_up_steps_and_fields_are_rejected(): void
    {
        $eventId = $this->get(route('lost-dogs.create'))->viewData('eventId');

        $this->report($eventId, ['stage' => 'step_reached', 'step' => 'no_such_step'])->assertUnprocessable();
        $this->report($eventId, ['stage' => 'step_reached'])->assertUnprocessable();
        $this->report($eventId, ['stage' => 'step_blocked', 'step' => 'mascota'])->assertUnprocessable();
        $this->report($eventId, ['stage' => 'step_blocked', 'step' => 'mascota', 'field' => '<script>'])->assertUnprocessable();
    }

    public function test_guests_cannot_report(): void
    {
        auth()->logout();

        $this->report(date('Ymd').'-LD-'.Str::random(20), ['stage' => 'resumed'])->assertUnauthorized();
    }

    public function test_publishing_an_opened_form_records_it_as_submitted(): void
    {
        $opened = FormFunnelEvent::factory()->forEvent(date('Ymd').'-FD-'.Str::random(20), FormType::FOUND_DOG)->quick()->create();
        $submission = FormSubmission::factory()->create(['event_id' => $opened->event_id, 'type' => FormType::FOUND_DOG->value]);

        event(new FormSubmitted($submission));

        $submitted = FormFunnelEvent::query()->where('event_id', $opened->event_id)->where('stage', FormFunnelStage::Submitted)->sole();

        $this->assertSame(FormType::FOUND_DOG, $submitted->form_type);
        $this->assertSame(FormFunnelVariant::Quick, $submitted->variant);
    }

    public function test_a_submission_whose_form_was_never_opened_is_not_counted(): void
    {
        $submission = FormSubmission::factory()->create();

        event(new FormSubmitted($submission));

        $this->assertSame(0, FormFunnelEvent::query()->count());
    }

    public function test_forms_outside_lost_and_found_are_not_measured(): void
    {
        app(FormFunnel::class)->opened(date('Ymd').'-SD-'.Str::random(20), FormType::SEEN_DOG, $this->user);

        $this->assertSame(0, FormFunnelEvent::query()->count());
    }

    public function test_old_rows_are_pruned_and_recent_ones_kept(): void
    {
        $old = FormFunnelEvent::factory()->create(['occurred_at' => now()->subDays(FormFunnelEvent::RETENTION_DAYS + 1)]);
        $recent = FormFunnelEvent::factory()->create(['occurred_at' => now()->subDays(FormFunnelEvent::RETENTION_DAYS - 1)]);

        $this->artisan('model:prune', ['--model' => [FormFunnelEvent::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function report(string $eventId, array $data): TestResponse
    {
        return $this->postJson(route('form-funnel.store'), ['event_id' => $eventId] + $data);
    }
}
