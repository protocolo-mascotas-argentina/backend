<?php

namespace Tests\Feature\QuickSighting;

use App\Enums\ContactUnlockVerdict;
use App\Enums\QuickSightingFunnelStep;
use App\Enums\SighterAnswer;
use App\Enums\SighterStillThere;
use App\Http\Controllers\SighterVerdictController;
use App\Mail\SighterSaysThisIsIt;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Models\UserBlock;
use App\Notifications\InAppNotification;
use App\Notifications\SighterSaysThisIsItTelegram;
use App\Services\ContactUnlock\ContactUnlockGate;
use App\Services\QuickSighting\SighterVerdicts;
use App\Services\QuickSighting\SightingFunnel;
use App\Settings\MatchingSettings;
use App\Settings\QuickSightingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(SighterVerdicts::class)]
#[CoversClass(SighterVerdictController::class)]
#[CoversClass(ContactUnlockGate::class)]
class SighterVerdictTest extends TestCase
{
    use DatabaseTransactions;

    private User $sighter;

    private QuickSightseeing $quickSightseeing;

    private SeenPet $seenPet;

    protected function setUp(): void
    {
        parent::setUp();

        QuickSightingSettings::fake(['liveFollowupV2' => true, 'delayMinutes' => 5]);
        MatchingSettings::fake([...app(MatchingSettings::class)->toArray(), 'matchThreshold' => 80]);
        Notification::fake();
        Mail::fake();

        $this->sighter = User::factory()->create(['phone' => null]);
        $this->seenPet = SeenPet::factory()->create([
            'user_id' => $this->sighter->id,
            'contact_id' => Contact::factory()->create(['email' => 'avistaje@test.com', 'mobile' => null]),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
        ]);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => date('Ymd').'-QS-'.Str::random(20),
            'user_id' => $this->sighter->id,
        ]);

        $this->quickSightseeing = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'species' => 'DOG',
            'user_id' => $this->sighter->id,
            'linked_post_id' => $this->seenPet->id,
            'linked_post_type' => SeenPet::class,
            'linked_at' => now(),
            'scanned_at' => now(),
        ]);
    }

    private function pair(int $match = 60, ?LostPet $lostPet = null): PetSightseeing
    {
        $lostPet ??= LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $this->seenPet->id,
            'score' => $match,
            'match' => $match,
            'version' => 6,
            'distance' => 2,
            'votes_balance' => 0,
        ]);
    }

    private function answer(PetSightseeing $pair, array $body, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->sighter)->postJson(route('quick-sighting.verdict', [
            'token' => $this->quickSightseeing->formSubmission->event_id,
            'petSightseeing' => $pair->id,
        ]), $body);
    }

    private function unlockVerdictFor(User $viewer, PetSightseeing $pair): ?ContactUnlockVerdict
    {
        $gate = app(ContactUnlockGate::class);
        $unlockPair = $gate->pairOf($viewer, $pair->fresh());

        return $unlockPair === null ? null : $gate->verdict($viewer, $unlockPair);
    }

    public function test_this_is_it_alerts_the_family_and_the_team_once(): void
    {
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'yes', 'still_there' => 'yes', 'can_hold' => true])
            ->assertOk()
            ->assertJson(['answer' => 'yes', 'alerted' => true]);
        $this->answer($pair, ['answer' => 'yes', 'still_there' => 'yes', 'can_hold' => true])->assertOk();

        Notification::assertSentToTimes($pair->lostPet->user, InAppNotification::class, 1);
        Notification::assertSentOnDemandTimes(SighterSaysThisIsItTelegram::class, 1);
        Mail::assertSent(SighterSaysThisIsIt::class, 1);

        $verdict = SighterVerdict::query()->sole();
        $this->assertSame(SighterStillThere::Yes, $verdict->still_there);
        $this->assertTrue($verdict->can_hold);
        $this->assertTrue($verdict->isUrgent());

        $steps = Activity::query()->where('log_name', SightingFunnel::LOG_NAME)->where('subject_id', $this->quickSightseeing->id)->pluck('event')->all();
        $this->assertContains(QuickSightingFunnelStep::MatchAnswered->value, $steps);
        $this->assertContains(QuickSightingFunnelStep::ThisIsIt->value, $steps);
    }

    public function test_the_family_hears_the_animal_is_injured(): void
    {
        $this->quickSightseeing->forceFill(['is_injured' => true])->save();
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'yes'])->assertOk();

        Notification::assertSentTo($pair->lostPet->user, InAppNotification::class, fn (InAppNotification $notification): bool => str_starts_with($notification->body, 'Dice que está herida.'));
    }

    public function test_the_email_never_carries_the_sighters_contact(): void
    {
        $this->sighter->forceFill(['phone' => '11 4444 5555'])->save();
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => true])->assertOk();

        Mail::assertSent(SighterSaysThisIsIt::class, function (SighterSaysThisIsIt $mail): bool {
            $html = $mail->render();

            return ! str_contains($html, '11 4444 5555') && ! str_contains($html, 'avistaje@test.com');
        });
    }

    public function test_no_email_without_the_essentials_grant(): void
    {
        $pair = $this->pair(lostPet: LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]));

        $this->answer($pair, ['answer' => 'yes'])->assertOk();

        Mail::assertNotSent(SighterSaysThisIsIt::class);
        Notification::assertSentTo($pair->lostPet->user, InAppNotification::class);
    }

    public function test_not_it_is_kept_without_alerting_anyone(): void
    {
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'no'])->assertOk()->assertJson(['answer' => 'no', 'alerted' => false]);

        $this->assertSame(SighterAnswer::NotIt, SighterVerdict::query()->sole()->answer);
        Notification::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_sharing_the_contact_needs_a_phone_and_keeps_it(): void
    {
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => true])->assertJsonValidationErrors('phone');

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => true, 'phone' => '11 5555 1234'])->assertOk();

        $this->assertSame('11 5555 1234', $this->sighter->fresh()->phone);
        $this->assertSame('11 5555 1234', $this->seenPet->contact->fresh()->mobile);
    }

    public function test_only_the_sighter_can_answer_and_only_their_pairs(): void
    {
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'yes'], User::factory()->create())->assertForbidden();

        $otherPair = PetSightseeing::create([
            'lost_pet_id' => LostPet::factory()->create()->id,
            'seen_pet_id' => SeenPet::factory()->create()->id,
            'score' => 90, 'match' => 90, 'version' => 6, 'distance' => 1,
        ]);
        $this->answer($otherPair, ['answer' => 'yes'])->assertForbidden();

        $this->assertSame(0, SighterVerdict::query()->count());
    }

    public function test_guests_cannot_answer(): void
    {
        $pair = $this->pair();

        $this->postJson(route('quick-sighting.verdict', [
            'token' => $this->quickSightseeing->formSubmission->event_id,
            'petSightseeing' => $pair->id,
        ]), ['answer' => 'yes'])->assertUnauthorized();
    }

    public function test_past_the_per_sighting_cap_the_answer_is_kept_but_nobody_is_alerted(): void
    {
        $first = $this->pair();
        $second = $this->pair();
        $third = $this->pair();

        $this->answer($first, ['answer' => 'yes'])->assertOk();
        $this->answer($second, ['answer' => 'yes'])->assertOk();
        $this->answer($third, ['answer' => 'yes'])->assertOk()->assertJson(['alerted' => false]);

        $this->assertNotNull(SighterVerdict::query()->where('pet_sightseeing_id', $third->id)->sole()->capped_at);
        Notification::assertNotSentTo($third->lostPet->user, InAppNotification::class);
        Notification::assertSentOnDemandTimes(SighterSaysThisIsItTelegram::class, 2);
    }

    public function test_past_the_daily_cap_nobody_is_alerted(): void
    {
        foreach (range(1, SighterVerdicts::MAX_PER_DAY) as $ignored) {
            SighterVerdict::factory()->create([
                'pet_sightseeing_id' => PetSightseeing::create([
                    'lost_pet_id' => LostPet::factory()->create()->id,
                    'seen_pet_id' => SeenPet::factory()->create()->id,
                    'score' => 90, 'match' => 90, 'version' => 6, 'distance' => 1,
                ])->id,
                'user_id' => $this->sighter->id,
            ]);
        }
        $pair = $this->pair();

        $this->answer($pair, ['answer' => 'yes'])->assertOk()->assertJson(['alerted' => false]);

        Notification::assertNotSentTo($pair->lostPet->user, InAppNotification::class);
    }

    public function test_a_vouch_with_contact_opens_it_to_the_family_without_votes_or_score(): void
    {
        $pair = $this->pair(match: 55);
        $family = $pair->lostPet->user;

        $this->assertNull($this->unlockVerdictFor($family, $pair));

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => true, 'phone' => '11 5555 1234'])->assertOk();

        $this->assertSame(ContactUnlockVerdict::Unlockable, $this->unlockVerdictFor($family, $pair));

        $this->actingAs($family)
            ->postJson(route('api.pet.contact.details', $this->seenPet->petable))
            ->assertOk()
            ->assertJson(['success' => true, 'mobile' => '11 5555 1234']);

        $this->actingAs($family)->get(route('pet.sightseeings.show', $pair))
            ->assertSee('Quien la vio dice que es tu mascota');
    }

    public function test_without_consent_the_contact_stays_closed(): void
    {
        $pair = $this->pair(match: 92);
        $family = $pair->lostPet->user;

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => false])->assertOk();

        $this->assertSame(ContactUnlockVerdict::AwaitingVotes, $this->unlockVerdictFor($family, $pair));
    }

    public function test_changing_to_not_it_closes_the_contact_again(): void
    {
        $pair = $this->pair(match: 55);
        $family = $pair->lostPet->user;

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => true, 'phone' => '11 5555 1234'])->assertOk();
        $this->answer($pair, ['answer' => 'no'])->assertOk();

        $this->assertNull($this->unlockVerdictFor($family, $pair));
    }

    public function test_a_block_still_withholds_a_vouched_contact(): void
    {
        $pair = $this->pair(match: 92);
        $family = $pair->lostPet->user;

        $this->answer($pair, ['answer' => 'yes', 'shares_contact' => true, 'phone' => '11 5555 1234'])->assertOk();
        UserBlock::query()->create(['blocker_id' => $this->sighter->id, 'blocked_id' => $family->id]);

        $this->assertSame(ContactUnlockVerdict::Withheld, $this->unlockVerdictFor($family, $pair));
    }

    public function test_status_lists_the_sighters_answers_only_to_them(): void
    {
        $pair = $this->pair(match: 85);
        $this->answer($pair, ['answer' => 'no'])->assertOk();
        $url = route('quick-sighting.followup.status', ['token' => $this->quickSightseeing->formSubmission->event_id]);

        $this->actingAs($this->sighter)->getJson($url)
            ->assertJsonPath('can_answer', true)
            ->assertJsonPath('needs_phone', true)
            ->assertJsonPath('matches.0.answer', 'no');

        $this->actingAs(User::factory()->create())->getJson($url)
            ->assertJsonPath('can_answer', false)
            ->assertJsonPath('matches.0.answer', null);
    }
}
