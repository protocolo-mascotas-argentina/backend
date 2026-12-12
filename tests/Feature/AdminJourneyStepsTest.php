<?php

namespace Tests\Feature;

use App\Enums\DashboardPersona;
use App\Enums\JourneyPhase;
use App\Http\Controllers\Admin\AdminJourneyStepsController;
use App\Models\JourneyStep;
use App\Models\User;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminJourneyStepsController::class)]
class AdminJourneyStepsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_operator_creates_a_species_specific_step(): void
    {
        $this->actingAs($this->operator())
            ->post(route('admin.journey.store'), $this->payload([
                'species' => Species::CAT->value,
                'title' => 'Revisá debajo de los autos',
            ]))
            ->assertRedirect(route('admin.journey.index'));

        $step = JourneyStep::firstOrFail();

        $this->assertSame(Species::CAT, $step->species);
        $this->assertSame(JourneyPhase::Blitz, $step->phase);
        $this->assertTrue($step->is_active);
    }

    public function test_an_unknown_action_key_is_rejected(): void
    {
        $this->actingAs($this->operator())
            ->post(route('admin.journey.store'), $this->payload(['action_key' => 'no_such_handler']))
            ->assertSessionHasErrors('action_key');

        $this->assertSame(0, JourneyStep::count());
    }

    public function test_an_operator_configures_a_video_step_from_any_youtube_link(): void
    {
        $this->actingAs($this->operator())
            ->post(route('admin.journey.store'), $this->payload([
                'title' => 'Mirá cómo buscar de noche',
                'action_key' => 'watch_video',
                'video' => 'https://youtu.be/dQw4w9WgXcQ?feature=share',
            ]))
            ->assertRedirect(route('admin.journey.index'));

        $step = JourneyStep::firstOrFail();

        $this->assertSame('watch_video', $step->action_key);
        $this->assertSame(
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            $step->actionConfig('video'),
            'The link is normalised on the way in, so the page never renders raw operator input.'
        );
    }

    public function test_a_video_step_without_a_video_is_rejected(): void
    {
        $this->actingAs($this->operator())
            ->post(route('admin.journey.store'), $this->payload(['action_key' => 'watch_video']))
            ->assertSessionHasErrors('video');

        $this->assertSame(0, JourneyStep::count());
    }

    public function test_a_link_that_is_not_a_youtube_video_is_rejected(): void
    {
        $this->actingAs($this->operator())
            ->post(route('admin.journey.store'), $this->payload([
                'action_key' => 'watch_video',
                'video' => 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ',
            ]))
            ->assertSessionHasErrors('video');

        $this->assertSame(0, JourneyStep::count());
    }

    public function test_changing_a_step_away_from_video_clears_its_configuration(): void
    {
        $step = JourneyStep::factory()->withAction('watch_video')->create([
            'action_config' => ['video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
        ]);

        $this->actingAs($this->operator())
            ->put(route('admin.journey.update', $step), $this->payload([
                'title' => $step->title,
                'action_key' => 'poster',
            ]))
            ->assertRedirect(route('admin.journey.index'));

        $this->assertNull($step->refresh()->action_config);
    }

    public function test_deleting_retires_the_step_without_losing_case_history(): void
    {
        $step = JourneyStep::factory()->create();

        $this->actingAs($this->operator())
            ->delete(route('admin.journey.destroy', $step))
            ->assertRedirect(route('admin.journey.index'));

        $step = JourneyStep::withTrashed()->findOrFail($step->id);

        $this->assertTrue($step->trashed());
        $this->assertFalse($step->is_active);
    }

    public function test_a_regular_user_cannot_touch_the_catalog(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.journey.index'))
            ->assertForbidden();
    }

    private function operator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'persona' => DashboardPersona::Family->value,
            'species' => Species::ANY->value,
            'phase' => JourneyPhase::Blitz->value,
            'day_offset' => 0,
            'position' => 0,
            'title' => 'Generá el cartel',
            'body' => 'Con un clic armamos el cartel con su foto y tus datos de contacto.',
            'cta_label' => 'Generar el cartel',
            'is_active' => 1,
        ], $overrides);
    }
}
