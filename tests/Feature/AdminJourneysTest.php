<?php

namespace Tests\Feature;

use App\Enums\JourneyStepStatus;
use App\Http\Controllers\Admin\AdminJourneysController;
use App\Models\Contact;
use App\Models\JourneyStep;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\JourneyOverview;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminJourneysController::class)]
#[CoversClass(JourneyOverview::class)]
class AdminJourneysTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_moderator_sees_the_journeys_of_active_cases(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);

        $pet = $this->lostCase();
        app(BuildJourney::class)->handle($pet);

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.index'))
            ->assertOk()
            ->assertSee('MMN '.$pet->id)
            ->assertSee('Firulais');
    }

    public function test_a_closed_case_drops_off_the_panel(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        app(BuildJourney::class)->handle($pet);
        $pet->lostPet->update(['status' => PostStatus::REUNITED->value]);

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.index'))
            ->assertOk()
            ->assertDontSee('MMN '.$pet->id);
    }

    public function test_the_stalled_filter_finds_a_case_that_owes_steps_and_did_nothing(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $moving = $this->lostCase(lostAt: now()->subDays(40));
        $stuck = $this->lostCase(lostAt: now()->subDays(40));

        app(BuildJourney::class)->handle($moving)->states->firstOrFail()->update([
            'status' => JourneyStepStatus::Done,
            'completed_at' => now()->subDay(),
        ]);
        app(BuildJourney::class)->handle($stuck);

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.index', ['estado' => 'stalled']))
            ->assertOk()
            ->assertSee('MMN '.$stuck->id)
            ->assertDontSee('MMN '.$moving->id);
    }

    public function test_a_step_the_platform_ticked_itself_does_not_count_as_the_family_starting(): void
    {
        JourneyStep::factory()->onDay(0)->withAction('improve_photo')->create();
        JourneyStep::factory()->onDay(0)->create(['title' => 'Salí a recorrer la zona']);

        $pet = $this->lostCase();

        $this->artisan('app:build-journeys')->assertSuccessful();

        $progress = $pet->refresh()->journeyProgress;

        $this->assertSame(
            1,
            $progress->states()->where('status', JourneyStepStatus::Done->value)->count(),
            'The healthy-photo step should have auto-completed.'
        );

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.index', ['estado' => 'untouched']))
            ->assertOk()
            ->assertSee('MMN '.$pet->id);
    }

    public function test_the_panel_can_be_searched_by_case_number(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $wanted = $this->lostCase();
        $other = $this->lostCase();

        app(BuildJourney::class)->handle($wanted);
        app(BuildJourney::class)->handle($other);

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.index', ['buscar' => $wanted->id]))
            ->assertOk()
            ->assertSee('MMN '.$wanted->id)
            ->assertDontSee('MMN '.$other->id);
    }

    public function test_the_case_page_shows_the_steps_and_what_the_family_did(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);
        JourneyStep::factory()->onDay(40)->create(['title' => 'Volvé a pegar carteles']);

        $pet = $this->lostCase(lostAt: now());
        $progress = app(BuildJourney::class)->handle($pet);
        $progress->states->sortBy('due_at')->firstOrFail()->update([
            'status' => JourneyStepStatus::Done,
            'completed_at' => now(),
            'emailed_at' => now()->subHour(),
        ]);

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.show', $progress))
            ->assertOk()
            ->assertSee('Generá el cartel')
            ->assertSee('Volvé a pegar carteles')
            ->assertSee('Marcado por la familia')
            ->assertSee('Enviado por correo');
    }

    public function test_support_staff_cannot_reach_the_panel(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('view dashboard');
        $user->givePermissionTo('view dashboard');

        $this->actingAs($user)
            ->get(route('admin.journeys.index'))
            ->assertForbidden();
    }

    public function test_the_panel_is_read_only_for_moderators(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $state = app(BuildJourney::class)->handle($pet)->states->firstOrFail();

        $this->actingAs($this->moderator())
            ->post(route('pet.journey.steps.status', ['pet' => $pet, 'state' => $state]), ['status' => 'done'])
            ->assertForbidden();

        $this->assertSame(JourneyStepStatus::Pending, $state->refresh()->status);
    }

    public function test_the_backfill_command_gives_every_active_case_a_journey(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);

        $pet = $this->lostCase();

        $this->assertFalse($pet->journeyProgress()->exists());

        $this->artisan('app:build-journeys')->assertSuccessful();

        $this->assertTrue($pet->refresh()->journeyProgress()->exists());

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.index'))
            ->assertOk()
            ->assertSee('MMN '.$pet->id);
    }

    public function test_the_backfill_command_leaves_closed_cases_alone(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $pet->lostPet->update(['status' => PostStatus::REUNITED->value]);

        $this->artisan('app:build-journeys')->assertSuccessful();

        $this->assertFalse($pet->refresh()->journeyProgress()->exists());
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('manage posts');
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function lostCase(?Carbon $lostAt = null): Pet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => 'Firulais']);

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create(['email' => 'familia@example.com'])->id,
            'location_id' => Location::factory()->create()->id,
            'status' => PostStatus::ACTIVE->value,
            'lost_at' => $lostAt ?? now()->subDays(5),
        ]);

        return $pet->refresh();
    }
}
