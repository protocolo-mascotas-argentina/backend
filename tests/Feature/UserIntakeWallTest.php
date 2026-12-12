<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireUserIntake;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\UserIntake;
use App\Services\Intake\IntakeGate;
use App\Settings\IntakeSettings;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(RequireUserIntake::class)]
#[CoversClass(IntakeGate::class)]
class UserIntakeWallTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configure(enabled: true, graceDays: 2, snoozeDays: 3, maxSnoozes: 2, sightingGraceDays: 15);
    }

    public function test_an_account_without_posts_is_walled_after_the_grace_period_and_brought_back_after(): void
    {
        $user = $this->silentFor(days: 3);

        $this->actingAs($user)
            ->get(route('pets.mine'))
            ->assertRedirect(route('intake.show'))
            ->assertSessionHas('url.intended', route('pets.mine'));
    }

    public function test_a_fresh_account_is_left_alone(): void
    {
        $this->actingAs($this->silentFor(days: 1))
            ->get(route('pets.mine'))
            ->assertOk();
    }

    public function test_unverified_accounts_are_walled_too(): void
    {
        $user = User::factory()->unverified()->create(['created_at' => now()->subDays(5)]);

        $this->actingAs($user)
            ->get(route('pets.mine'))
            ->assertRedirect(route('intake.show'));
    }

    public function test_anyone_who_posted_a_lost_or_found_case_is_never_walled(): void
    {
        $withLost = $this->silentFor(days: 40);
        LostPet::factory()->create(['user_id' => $withLost->id]);

        $withFound = $this->silentFor(days: 40);
        FoundPet::factory()->create(['user_id' => $withFound->id]);

        $withDeletedSubmission = $this->silentFor(days: 40);
        FormSubmission::factory()->create(['user_id' => $withDeletedSubmission->id, 'type' => FormType::FOUND_CAT->value])->delete();

        foreach ([$withLost, $withFound, $withDeletedSubmission] as $user) {
            $this->actingAs($user)->get(route('pets.mine'))->assertOk();
        }
    }

    public function test_accounts_that_only_reported_sightings_get_the_longer_grace_period(): void
    {
        $withSeenPost = $this->silentFor(days: 10);
        SeenPet::factory()->create(['user_id' => $withSeenPost->id]);

        $withQuickSighting = $this->silentFor(days: 10);
        QuickSightseeing::factory()->create(['user_id' => $withQuickSighting->id]);

        $withSightingForm = $this->silentFor(days: 10);
        FormSubmission::factory()->create(['user_id' => $withSightingForm->id, 'type' => 'QS']);

        foreach ([$withSeenPost, $withQuickSighting, $withSightingForm] as $user) {
            $this->actingAs($user)
                ->get(route('pets.mine'))
                ->assertOk()
                ->assertSessionHas('intake.quiet_until', $user->created_at->copy()->addDays(15)->getTimestamp());
        }

        foreach ([$withSeenPost, $withQuickSighting, $withSightingForm] as $user) {
            $user->forceFill(['created_at' => now()->subDays(16)])->save();
            $this->flushSession();

            $this->actingAs($user)->get(route('pets.mine'))->assertRedirect(route('intake.show'));
        }
    }

    public function test_the_sighting_grace_period_follows_the_settings(): void
    {
        $user = $this->silentFor(days: 10);
        SeenPet::factory()->create(['user_id' => $user->id]);

        $this->configure(sightingGraceDays: 7);

        $this->actingAs($user)->get(route('pets.mine'))->assertRedirect(route('intake.show'));
    }

    public function test_once_known_to_have_posted_the_session_skips_the_lookup(): void
    {
        $user = $this->silentFor(days: 10);
        LostPet::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('pets.mine'))->assertOk()->assertSessionHas('intake.has_posted', true);
    }

    public function test_staff_banned_and_anonymized_accounts_are_never_walled(): void
    {
        $staff = $this->silentFor(days: 10);
        $staff->assignRole(Role::findOrCreate('moderator'));

        $this->actingAs($staff)->get(route('pets.mine'))->assertOk();

        $gate = app(IntakeGate::class);
        $this->assertFalse($gate->mustAsk($this->silentFor(days: 10, attributes: ['banned_at' => now()])));
        $this->assertFalse($gate->mustAsk($this->silentFor(days: 10, attributes: ['anonymized_at' => now()])));
    }

    public function test_posting_paying_messaging_and_leaving_are_never_walled(): void
    {
        $user = $this->silentFor(days: 3);

        foreach (['lost-dogs.create', 'found-cats.create', 'seen-pets.create', 'quick-sighting.create', 'inbox.index', 'profile.edit', 'privacy'] as $route) {
            $response = $this->actingAs($user)->get(route($route));
            $this->assertNotSame(route('intake.show'), $response->headers->get('Location'), "{$route} was walled");
        }
    }

    public function test_only_page_views_are_walled(): void
    {
        $user = $this->silentFor(days: 3);

        $this->actingAs($user)->getJson(route('pets.mine'))->assertOk();
        $this->actingAs($user)->get(route('pets.mine'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    public function test_an_admin_impersonating_the_account_is_not_walled(): void
    {
        $user = $this->silentFor(days: 3);

        $this->actingAs($user)
            ->withSession(['impersonate' => ['impersonator_id' => 1, 'impersonated_id' => $user->id]])
            ->get(route('pets.mine'))
            ->assertOk();
    }

    public function test_answered_or_snoozed_accounts_go_through_until_the_snooze_runs_out(): void
    {
        $answered = $this->silentFor(days: 10);
        UserIntake::factory()->create(['user_id' => $answered->id]);
        $this->actingAs($answered)->get(route('pets.mine'))->assertOk();

        $snoozed = $this->silentFor(days: 10);
        $intake = UserIntake::factory()->unanswered()->create(['user_id' => $snoozed->id, 'snoozed_until' => now()->addDay(), 'snooze_count' => 1]);
        $this->actingAs($snoozed)->get(route('pets.mine'))->assertOk();

        $intake->update(['snoozed_until' => now()->subMinute()]);
        $this->actingAs($snoozed->fresh())->get(route('pets.mine'))->assertRedirect(route('intake.show'));
    }

    public function test_the_wall_follows_the_runtime_settings(): void
    {
        $user = $this->silentFor(days: 3);

        $this->configure(enabled: false);
        $this->actingAs($user)->get(route('pets.mine'))->assertOk();

        $this->configure(enabled: true, graceDays: 5);
        $this->actingAs($user)->get(route('pets.mine'))->assertOk();

        $this->configure(graceDays: 3);
        $this->actingAs($user)->get(route('pets.mine'))->assertRedirect(route('intake.show'));
    }

    public function test_guests_are_never_walled(): void
    {
        $this->get(route('how-it-works'))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function silentFor(int $days, array $attributes = []): User
    {
        return User::factory()->create(['created_at' => now()->subDays($days), ...$attributes]);
    }

    private function configure(?bool $enabled = null, ?int $graceDays = null, ?int $snoozeDays = null, ?int $maxSnoozes = null, ?int $sightingGraceDays = null): void
    {
        $settings = app(IntakeSettings::class);
        $settings->enabled = $enabled ?? $settings->enabled;
        $settings->graceDays = $graceDays ?? $settings->graceDays;
        $settings->sightingGraceDays = $sightingGraceDays ?? $settings->sightingGraceDays;
        $settings->snoozeDays = $snoozeDays ?? $settings->snoozeDays;
        $settings->maxSnoozes = $maxSnoozes ?? $settings->maxSnoozes;
        $settings->save();
    }
}
