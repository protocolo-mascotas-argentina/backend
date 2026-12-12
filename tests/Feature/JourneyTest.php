<?php

namespace Tests\Feature;

use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use App\Http\Controllers\PetJourneyController;
use App\Models\Contact;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\JourneyStepState;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\Pet;
use App\Models\SocialGroup;
use App\Models\User;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\DueJourneySteps;
use App\Services\Journey\PresentJourney;
use App\Services\Journey\SyncJourneyProgress;
use App\Utils\Enums\OutreachTargetStatus;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BuildJourney::class)]
#[CoversClass(SyncJourneyProgress::class)]
#[CoversClass(DueJourneySteps::class)]
#[CoversClass(PetJourneyController::class)]
class JourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_materialises_the_steps_of_the_family_arc(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);
        JourneyStep::factory()->onDay(3)->create(['title' => 'Pegá carteles']);
        JourneyStep::factory()->transit()->onDay(0)->create(['title' => 'Escaneá el chip']);

        $pet = $this->lostCase();

        $progress = app(BuildJourney::class)->handle($pet);

        $this->assertNotNull($progress);
        $this->assertSame(
            ['Generá el cartel', 'Pegá carteles'],
            $progress->states->sortBy('due_at')->pluck('step.title')->all(),
            'A family case must not be given the transit arc.'
        );
    }

    public function test_it_only_gives_a_case_the_steps_written_for_its_species(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Revisá la foto']);
        JourneyStep::factory()->forSpecies(Species::DOG)->onDay(1)->create(['title' => 'Recorré la zona llamándola']);
        JourneyStep::factory()->forSpecies(Species::CAT)->onDay(1)->create(['title' => 'Revisá debajo de los autos']);

        $progress = app(BuildJourney::class)->handle($this->lostCase(species: Species::CAT));

        $titles = $progress->states->pluck('step.title')->sort()->values()->all();

        $this->assertSame(['Revisá debajo de los autos', 'Revisá la foto'], $titles);
    }

    public function test_day_offsets_are_counted_from_the_loss_not_from_the_post(): void
    {
        JourneyStep::factory()->onDay(2)->create();

        $pet = $this->lostCase(lostAt: now()->subDay(), createdAt: now()->subDays(20));

        $progress = app(BuildJourney::class)->handle($pet);

        $this->assertTrue(
            $progress->states->first()->due_at->isFuture(),
            'A case reported late must not be told to act in the first 48 hours.'
        );
    }

    public function test_rebuilding_adds_new_steps_and_leaves_the_family_choices_alone(): void
    {
        $skippable = JourneyStep::factory()->onDay(0)->create(['title' => 'Pedir recompensa']);

        $pet = $this->lostCase();
        $builder = app(BuildJourney::class);

        $progress = $builder->handle($pet);
        $progress->states->firstOrFail()->update(['status' => JourneyStepStatus::Skipped]);

        JourneyStep::factory()->onDay(1)->create(['title' => 'Avisá en los comercios']);

        $builder->handle($pet->refresh());

        $states = JourneyStepState::where('journey_progress_id', $progress->id)->with('step')->get();

        $this->assertCount(2, $states);
        $this->assertSame(
            JourneyStepStatus::Skipped,
            $states->firstWhere('journey_step_id', $skippable->id)->status,
            'A step the family ruled out must not come back as pending.'
        );
    }

    public function test_it_auto_completes_a_step_the_platform_can_see_was_done(): void
    {
        JourneyStep::factory()->onDay(0)->withAction('outreach_groups')->create();

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $this->assertSame(0, app(SyncJourneyProgress::class)->handle($progress));

        $plan = OutreachPlan::create(['pet_id' => $pet->id]);
        OutreachTarget::create([
            'outreach_plan_id' => $plan->id,
            'social_group_id' => SocialGroup::factory()->create()->id,
            'status' => OutreachTargetStatus::PUBLISHED,
        ]);

        $this->assertSame(1, app(SyncJourneyProgress::class)->handle($progress->fresh(['states.step'])->setRelation('pet', $pet)));

        $state = JourneyStepState::where('journey_progress_id', $progress->id)->firstOrFail();

        $this->assertSame(JourneyStepStatus::Done, $state->status);
        $this->assertSame(JourneyStepSource::Auto, $state->source);
    }

    public function test_a_closed_case_owes_nothing(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $this->assertCount(1, app(DueJourneySteps::class)->handle($progress));

        $pet->lostPet->update(['status' => PostStatus::REUNITED->value]);

        $progress = JourneyProgress::with('pet')->findOrFail($progress->id);

        $this->assertCount(0, app(DueJourneySteps::class)->handle($progress), 'A reunited family must never be nudged to keep looking.');
    }

    public function test_snoozed_and_future_steps_are_not_due(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Ahora']);
        JourneyStep::factory()->onDay(30)->create(['title' => 'Más adelante']);
        $snoozable = JourneyStep::factory()->onDay(0)->create(['title' => 'Postergado']);

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        JourneyStepState::where('journey_progress_id', $progress->id)
            ->where('journey_step_id', $snoozable->id)
            ->update(['status' => JourneyStepStatus::Snoozed, 'snoozed_until' => now()->addDays(7)]);

        $due = app(DueJourneySteps::class)->handle($progress->fresh(['states.step'])->setRelation('pet', $pet), 10);

        $this->assertSame(['Ahora'], $due->pluck('step.title')->all());
    }

    public function test_the_owner_ticks_a_step_off(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);
        $progress = app(BuildJourney::class)->handle($pet);
        $state = $progress->states->firstOrFail();

        $this->actingAs($owner)
            ->post(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'done'])
            ->assertRedirect();

        $state->refresh();

        $this->assertSame(JourneyStepStatus::Done, $state->status);
        $this->assertSame(JourneyStepSource::Manual, $state->source);
        $this->assertSame($owner->id, $state->completed_by);
    }

    public function test_marking_a_step_over_ajax_returns_the_redrawn_progress(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);
        JourneyStep::factory()->onDay(1)->create(['title' => 'Avisá en los comercios']);

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);
        $progress = app(BuildJourney::class)->handle($pet);
        $state = $progress->states->sortBy('due_at')->firstOrFail();

        $response = $this->actingAs($owner)
            ->postJson(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'done'])
            ->assertOk();

        $response->assertJsonPath('step.isDone', true);
        $response->assertJsonPath('step.statusLabel', 'Hecho');
        $response->assertJsonPath('done', 1);
        $response->assertJsonPath('total', 2);
        $response->assertJsonPath('percent', 50);
        $response->assertJsonPath('next_step_title', 'Avisá en los comercios');
    }

    public function test_the_last_step_leaves_the_ajax_payload_without_a_next_step(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);
        $state = app(BuildJourney::class)->handle($pet)->states->firstOrFail();

        $this->actingAs($owner)
            ->postJson(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'done'])
            ->assertOk()
            ->assertJsonPath('percent', 100)
            ->assertJsonPath('next_step_id', null);
    }

    public function test_a_step_the_family_ruled_out_leaves_the_progress_denominator(): void
    {
        JourneyStep::factory()->onDay(0)->create();
        JourneyStep::factory()->onDay(0)->create();

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);
        $state = app(BuildJourney::class)->handle($pet)->states->firstOrFail();

        $this->actingAs($owner)
            ->postJson(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'skipped'])
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('done', 0);
    }

    public function test_the_next_step_prefers_one_that_is_already_due(): void
    {
        JourneyStep::factory()->onDay(30)->create(['title' => 'Todavía no toca']);
        JourneyStep::factory()->onDay(0)->create(['title' => 'Para hoy']);

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner, lostAt: now());
        $progress = app(BuildJourney::class)->handle($pet);

        $journey = app(PresentJourney::class)->handle($progress);

        $this->assertSame('Para hoy', $journey['nextStep']['title']);

        $future = $journey['phases'][0]['steps'];
        $futureStep = collect($future)->concat($journey['phases'][1]['steps'] ?? [])
            ->firstWhere('title', 'Todavía no toca');

        $this->assertFalse($futureStep['isDue'], 'A step whose day has not arrived must be marked as not due so the page can dim it.');
        $this->assertNotNull($futureStep['dueLabel']);
    }

    public function test_the_page_dims_the_steps_whose_day_has_not_arrived(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Para hoy']);
        JourneyStep::factory()->onDay(9)->create(['title' => 'Todavía no toca']);

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner, lostAt: now());

        $html = $this->actingAs($owner)
            ->get(route('pet.journey.show', $pet))
            ->assertOk()
            ->assertSee('Para hoy')
            ->assertSee('Todavía no toca')
            ->assertSee('En 9 días')
            ->getContent();

        $cards = [];
        preg_match_all('/<article id="paso-\d+"(.*?)<\/article>/s', $html, $matches);

        foreach ($matches[1] as $card) {
            preg_match('/<h3[^>]*>\s*(.*?)\s*<\/h3>/s', $card, $title);
            $cards[trim($title[1] ?? '')] = str_contains($card, 'opacity-50');
        }

        $this->assertFalse($cards['Para hoy'] ?? null, 'A step due today must be shown at full strength.');
        $this->assertTrue($cards['Todavía no toca'] ?? null, 'A step whose day has not arrived must be dimmed.');
    }

    public function test_a_video_step_embeds_its_player_and_links_out_to_youtube(): void
    {
        JourneyStep::factory()->onDay(0)->withAction('watch_video')->create([
            'title' => 'Mirá cómo pegar los carteles',
            'action_config' => ['video' => 'https://youtu.be/dQw4w9WgXcQ?t=30'],
        ]);

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);

        $this->actingAs($owner)
            ->get(route('pet.journey.show', $pet))
            ->assertOk()
            ->assertSee('Mirá cómo pegar los carteles')
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&amp;start=30', false)
            ->assertSee('https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30', false);
    }

    public function test_a_video_step_is_never_auto_completed(): void
    {
        JourneyStep::factory()->onDay(0)->withAction('watch_video')->create([
            'action_config' => ['video' => 'https://youtu.be/dQw4w9WgXcQ'],
        ]);

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $this->assertSame(0, app(SyncJourneyProgress::class)->handle($progress), 'Nobody can tell from here whether a video was watched.');
        $this->assertSame(JourneyStepStatus::Pending, $progress->states->firstOrFail()->refresh()->status);
    }

    public function test_a_video_step_configured_with_junk_degrades_to_plain_text(): void
    {
        JourneyStep::factory()->onDay(0)->withAction('watch_video')->create([
            'title' => 'Mirá el video',
            'action_config' => ['video' => 'https://vimeo.com/123456789'],
        ]);

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);

        $this->actingAs($owner)
            ->get(route('pet.journey.show', $pet))
            ->assertOk()
            ->assertSee('Mirá el video')
            ->assertDontSee('<iframe', false);
    }

    public function test_the_note_is_handwritten_and_can_be_switched_to_a_plain_font(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);

        $owner = User::factory()->create();
        $pet = $this->lostCase($owner);

        $html = $this->actingAs($owner)
            ->get(route('pet.journey.show', $pet))
            ->assertOk()
            ->assertSee('fonts.bunny.net/css?family=patrick-hand', false)
            ->assertSee('mm.journey.font', false)
            ->assertSee('Letra manuscrita')
            ->getContent();

        $this->assertStringContainsString(
            'html[data-journey-font="hand"] .journey-note',
            $html,
            'The handwriting rule must be scoped to the note, not the whole page.'
        );

        preg_match('/<h3 class="([^"]*)"[^>]*>\s*Generá el cartel/', $html, $title);
        $this->assertStringContainsString('journey-note', $title[1] ?? '', 'A step title is part of the note.');

        preg_match('/<button type="submit"[^>]*class="([^"]*)"/', $html, $button);
        $this->assertStringNotContainsString('journey-note', $button[1] ?? '', 'Controls keep the interface font.');
    }

    public function test_a_stranger_cannot_read_or_change_the_journey(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase(User::factory()->create());
        $progress = app(BuildJourney::class)->handle($pet);
        $state = $progress->states->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.journey.show', $pet))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'done'])
            ->assertForbidden();
    }

    public function test_the_signed_link_lets_a_family_without_an_account_track_the_journey(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);
        $state = $progress->states->firstOrFail();

        $this->get(route('pet.journey.show', $pet))->assertForbidden();

        $this->get($progress->signedUrl())->assertOk();

        $this->post(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'done'])
            ->assertRedirect();

        $this->assertSame(JourneyStepStatus::Done, $state->refresh()->status);
    }

    public function test_a_tampered_signature_is_rejected(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $this->get($progress->signedUrl().'&extra=1')->assertForbidden();
    }

    private function lostCase(?User $owner = null, ?Species $species = null, $lostAt = null, $createdAt = null): Pet
    {
        $pet = Pet::factory()->create([
            'species' => ($species ?? Species::DOG)->value,
            'name' => 'Firulais',
        ]);

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id,
            'contact_id' => Contact::factory()->create(['email' => 'familia@example.com'])->id,
            'location_id' => Location::factory()->create()->id,
            'status' => PostStatus::ACTIVE->value,
            'lost_at' => $lostAt ?? now()->subDays(10),
            'created_at' => $createdAt ?? now()->subDays(10),
        ]);

        return $pet->refresh();
    }
}
