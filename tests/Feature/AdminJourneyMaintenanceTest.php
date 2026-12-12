<?php

namespace Tests\Feature;

use App\Enums\JourneyStepStatus;
use App\Http\Controllers\Admin\AdminJourneyMaintenanceController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\JourneyStepState;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\DestroyJourney;
use App\Services\Journey\RebuildJourney;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminJourneyMaintenanceController::class)]
#[CoversClass(RebuildJourney::class)]
#[CoversClass(DestroyJourney::class)]
class AdminJourneyMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_moderator_builds_the_journey_of_a_case_that_has_none(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);
        JourneyStep::factory()->onDay(3)->create(['title' => 'Volvé a recorrer la zona']);

        $pet = $this->lostCase();

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.build', $pet))
            ->assertOk()
            ->assertJson(['status' => 'success', 'steps' => 2]);

        $this->assertSame(2, $pet->refresh()->journeyProgress->states()->count());
    }

    public function test_building_twice_is_refused_so_nothing_is_wiped_by_accident(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        app(BuildJourney::class)->handle($pet);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.build', $pet))
            ->assertStatus(409)
            ->assertJson(['status' => 'error']);
    }

    public function test_a_case_without_an_arc_gets_no_journey(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = Pet::factory()->create(['species' => Species::DOG->value]);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.build', $pet))
            ->assertStatus(422)
            ->assertJson(['status' => 'error']);

        $this->assertFalse($pet->refresh()->journeyProgress()->exists());
    }

    public function test_rebuilding_replaces_the_steps_with_the_current_catalog(): void
    {
        $retired = JourneyStep::factory()->onDay(0)->create(['title' => 'Paso viejo']);

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);
        $progress->states->firstOrFail()->update([
            'status' => JourneyStepStatus::Done,
            'completed_at' => now(),
        ]);

        $retired->update(['is_active' => false]);
        $fresh = JourneyStep::factory()->onDay(2)->create(['title' => 'Paso nuevo']);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.rebuild', $pet))
            ->assertOk()
            ->assertJson(['status' => 'success', 'steps' => 1, 'done' => 0]);

        $states = $progress->refresh()->states()->get();

        $this->assertCount(1, $states);
        $this->assertSame($fresh->id, $states->firstOrFail()->journey_step_id);
        $this->assertSame(JourneyStepStatus::Pending, $states->firstOrFail()->status);
        $this->assertSame(0, JourneyStepState::withTrashed()->where('journey_step_id', $retired->id)->count());
    }

    public function test_rebuilding_keeps_the_link_already_mailed_to_the_family(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $token = app(BuildJourney::class)->handle($pet)->token;

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.rebuild', $pet))
            ->assertOk();

        $this->assertSame($token, $pet->refresh()->journeyProgress->token);
    }

    public function test_rebuilding_ticks_off_again_what_the_platform_can_see(): void
    {
        JourneyStep::factory()->onDay(0)->withAction('improve_photo')->create();
        JourneyStep::factory()->onDay(0)->create(['title' => 'Salí a recorrer la zona']);

        $pet = $this->lostCase();
        app(BuildJourney::class)->handle($pet);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.rebuild', $pet))
            ->assertOk()
            ->assertJson(['status' => 'success', 'steps' => 2, 'done' => 1]);
    }

    public function test_rebuilding_moves_a_case_onto_the_arc_it_actually_walks(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Paso de familia']);
        JourneyStep::factory()->onDay(0)->transit()->create(['title' => 'Paso de tránsito']);

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $pet->lostPet->delete();
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'status' => PostStatus::ACTIVE->value,
            'found_at' => now()->subDays(2),
        ]);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.journeys.rebuild', $pet->refresh()))
            ->assertOk()
            ->assertJson(['steps' => 1]);

        $this->assertSame(
            'Paso de tránsito',
            $progress->refresh()->states()->with('step')->firstOrFail()->step->title
        );
    }

    public function test_deleting_removes_the_journey_and_its_history_for_good(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $this->actingAs($this->moderator())
            ->deleteJson(route('admin.journeys.destroy', $pet))
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertSame(0, JourneyProgress::withTrashed()->where('pet_id', $pet->id)->count());
        $this->assertSame(0, JourneyStepState::withTrashed()->where('journey_progress_id', $progress->id)->count());
    }

    public function test_a_deleted_journey_can_be_built_again(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        app(BuildJourney::class)->handle($pet);

        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->deleteJson(route('admin.journeys.destroy', $pet))
            ->assertOk();

        $this->actingAs($moderator)
            ->postJson(route('admin.journeys.build', $pet))
            ->assertOk()
            ->assertJson(['steps' => 1]);
    }

    public function test_deleting_a_journey_that_does_not_exist_says_so(): void
    {
        $pet = $this->lostCase();

        $this->actingAs($this->moderator())
            ->deleteJson(route('admin.journeys.destroy', $pet))
            ->assertNotFound()
            ->assertJson(['status' => 'error']);
    }

    public function test_the_case_page_offers_the_controls_to_the_team(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $pet->lostPet->update(['expires_at' => now()->addDays(10)]);

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('id="recorrido-equipo"', false)
            ->assertSee('Recorrido del caso')
            ->assertSee('Crear recorrido');
    }

    public function test_the_panel_offers_rebuild_and_delete_on_a_journey(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        $progress = app(BuildJourney::class)->handle($pet);

        $this->actingAs($this->moderator())
            ->get(route('admin.journeys.show', $progress))
            ->assertOk()
            ->assertSee('Reconstruir')
            ->assertSee('Eliminar recorrido');
    }

    public function test_support_staff_cannot_touch_the_journey_of_a_case(): void
    {
        JourneyStep::factory()->onDay(0)->create();

        $pet = $this->lostCase();
        app(BuildJourney::class)->handle($pet);

        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('view dashboard');
        $user->givePermissionTo('view dashboard');

        $this->actingAs($user)
            ->deleteJson(route('admin.journeys.destroy', $pet))
            ->assertForbidden();

        $this->assertTrue($pet->refresh()->journeyProgress()->exists());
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
