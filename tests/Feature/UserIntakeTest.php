<?php

namespace Tests\Feature;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use App\Http\Controllers\UserIntakeController;
use App\Http\Requests\StoreUserIntakeRequest;
use App\Models\User;
use App\Models\UserIntake;
use App\Notifications\BusinessIntakeTelegram;
use App\Services\Intake\IntakeNextStep;
use App\Settings\IntakeSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(UserIntakeController::class)]
#[CoversClass(StoreUserIntakeRequest::class)]
#[CoversClass(IntakeNextStep::class)]
class UserIntakeTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['services.telegram-bot-api.business_chat_id' => '-100123']);

        $settings = app(IntakeSettings::class);
        $settings->enabled = true;
        $settings->graceDays = 2;
        $settings->snoozeDays = 3;
        $settings->maxSnoozes = 2;
        $settings->save();

        $this->user = User::factory()->create(['created_at' => now()->subDays(3)]);
    }

    public function test_guests_must_log_in(): void
    {
        $this->get(route('intake.show'))->assertRedirect(route('login'));
        $this->post(route('intake.store'), $this->answer())->assertRedirect(route('login'));
    }

    public function test_the_form_lists_every_intent_and_identity_and_offers_later(): void
    {
        $response = $this->actingAs($this->user)->get(route('intake.show'))->assertOk();

        foreach ([...UserIntent::cases(), ...UserIdentity::cases()] as $option) {
            $response->assertSee($option->label());
        }

        $response->assertSee('Más tarde')->assertSee('No es público.');
    }

    public function test_answering_stores_the_intake_logs_it_and_shows_the_next_step(): void
    {
        $this->actingAs($this->user)
            ->post(route('intake.store'), $this->answer([
                'intents' => [UserIntent::Help->value, UserIntent::LostPet->value],
                'business_name' => 'Ignored',
            ]))
            ->assertRedirect(route('intake.thanks'));

        $intake = $this->user->intake()->firstOrFail();
        $this->assertNotNull($intake->answered_at);
        $this->assertSame(UserIdentity::Individual, $intake->identity);
        $this->assertTrue($intake->hasIntent(UserIntent::LostPet));
        $this->assertNull($intake->business_name, 'Business fields are only kept for businesses.');
        $this->assertTrue(Activity::query()->where('causer_id', $this->user->id)->where('description', 'nos contó sobre sí')->exists());

        $this->actingAs($this->user)
            ->get(route('intake.thanks'))
            ->assertOk()
            ->assertSee('data-step="lost"', false)
            ->assertSee(route('lost-dogs.create'))
            ->assertSee(route('search-walks.index'));

        $this->actingAs($this->user)->get(route('pets.mine'))->assertOk();
        Notification::assertNothingSent();
    }

    public function test_free_text_is_required_only_for_other_and_validation_speaks_spanish(): void
    {
        $this->actingAs($this->user)
            ->post(route('intake.store'), ['intents' => [], 'identity' => 'astronaut'])
            ->assertSessionHasErrors(['intents' => 'Elegí al menos un motivo.', 'identity' => 'Elegí una opción de la lista.']);

        $this->actingAs($this->user)
            ->post(route('intake.store'), $this->answer(['intents' => [UserIntent::Other->value], 'identity' => UserIdentity::Other->value]))
            ->assertSessionHasErrors(['intent_other', 'identity_other']);

        $this->actingAs($this->user)
            ->post(route('intake.store'), $this->answer(['intents' => [UserIntent::Curious->value], 'intent_other' => 'stale']))
            ->assertRedirect(route('intake.thanks'));

        $this->assertNull($this->user->intake()->firstOrFail()->intent_other);
    }

    public function test_a_business_keeps_its_contact_is_announced_once_and_told_we_will_reach_out(): void
    {
        $this->actingAs($this->user)
            ->post(route('intake.store'), $this->answer([
                'identity' => UserIdentity::Veterinary->value,
                'business_name' => 'Vet San Roque',
                'business_locality' => 'Morón',
                'business_contact' => '@vetsanroque',
            ]))
            ->assertRedirect(route('intake.thanks'));

        $intake = $this->user->intake()->firstOrFail();
        $this->assertSame('Vet San Roque', $intake->business_name);
        Notification::assertSentOnDemand(BusinessIntakeTelegram::class);

        $this->actingAs($this->user)->get(route('intake.thanks'))->assertSee('data-step="business"', false);

        $this->actingAs($this->user)->post(route('intake.store'), $this->answer([
            'identity' => UserIdentity::Veterinary->value,
            'business_name' => 'Veterinaria San Roque',
        ]));

        Notification::assertSentOnDemandTimes(BusinessIntakeTelegram::class, 1);
    }

    public function test_editing_from_the_profile_keeps_the_first_answer_date_and_hides_later(): void
    {
        $intake = UserIntake::factory()->create(['user_id' => $this->user->id, 'answered_at' => now()->subWeek()]);

        $this->actingAs($this->user)
            ->get(route('user.profile.edit'))
            ->assertSee(route('intake.show'))
            ->assertSee('Cambiar mis respuestas');

        $this->actingAs($this->user)
            ->get(route('intake.show'))
            ->assertOk()
            ->assertSee('Guardar cambios')
            ->assertDontSee('Más tarde');

        $this->actingAs($this->user)->post(route('intake.store'), $this->answer(['intents' => [UserIntent::Spread->value]]));

        $intake->refresh();
        $this->assertTrue($intake->answered_at->lt(now()->subDays(6)));
        $this->assertTrue($intake->hasIntent(UserIntent::Spread));
        $this->assertTrue(Activity::query()->where('causer_id', $this->user->id)->where('description', 'actualizó lo que nos contó sobre sí')->exists());
    }

    public function test_later_is_allowed_twice_and_returns_to_the_page_they_wanted(): void
    {
        $this->actingAs($this->user)->get(route('pets.mine'))->assertRedirect(route('intake.show'));

        $this->actingAs($this->user)
            ->post(route('intake.snooze'))
            ->assertRedirect(route('pets.mine'));

        $intake = $this->user->intake()->firstOrFail();
        $this->assertSame(1, $intake->snooze_count);
        $this->assertTrue($intake->snoozed_until->between(now()->addDays(3)->subMinute(), now()->addDays(3)->addMinute()));

        $intake->update(['snoozed_until' => now()->subMinute()]);
        $this->actingAs($this->user->fresh())->post(route('intake.snooze'));

        $intake->refresh()->update(['snoozed_until' => now()->subMinute()]);
        $this->assertSame(2, $intake->snooze_count);

        $this->actingAs($this->user->fresh())
            ->get(route('intake.show'))
            ->assertDontSee('Más tarde');

        $this->actingAs($this->user->fresh())
            ->post(route('intake.snooze'))
            ->assertRedirect(route('intake.show'))
            ->assertSessionHas('error');

        $this->assertSame(2, $intake->refresh()->snooze_count);
    }

    public function test_after_answering_they_can_continue_where_they_were_going(): void
    {
        $this->actingAs($this->user)->get(route('pets.mine'));
        $this->actingAs($this->user)->post(route('intake.store'), $this->answer());

        $this->actingAs($this->user)
            ->get(route('intake.continue'))
            ->assertRedirect(route('pets.mine'));
    }

    public function test_thanks_without_an_answer_goes_back_to_the_form(): void
    {
        $this->actingAs($this->user)->get(route('intake.thanks'))->assertRedirect(route('intake.show'));
    }

    public function test_next_step_priority_puts_a_case_to_post_first_and_the_tour_last(): void
    {
        $nextStep = app(IntakeNextStep::class);

        $found = $nextStep->for(UserIntake::factory()->intending([UserIntent::Help, UserIntent::FoundPet])->make());
        $this->assertSame('found', $found['primary']['key']);
        $this->assertSame(['help', 'tour'], array_column($found['secondary'], 'key'));

        $curious = $nextStep->for(UserIntake::factory()->intending([UserIntent::Curious])->make());
        $this->assertSame('tour', $curious['primary']['key']);
        $this->assertSame([], $curious['secondary']);

        $vet = $nextStep->for(UserIntake::factory()->intending([UserIntent::Adopt])->business()->make());
        $this->assertSame('business', $vet['primary']['key']);

        $seen = $nextStep->for(UserIntake::factory()->intending([UserIntent::SeenPet, UserIntent::Spread])->make());
        $this->assertSame('seen', $seen['primary']['key']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function answer(array $overrides = []): array
    {
        return [
            'intents' => [UserIntent::Curious->value],
            'identity' => UserIdentity::Individual->value,
            ...$overrides,
        ];
    }
}
