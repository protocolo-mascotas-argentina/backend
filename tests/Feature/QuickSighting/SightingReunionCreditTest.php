<?php

namespace Tests\Feature\QuickSighting;

use App\Enums\NotificationType;
use App\Enums\ReputationSignal;
use App\Events\PetReunited;
use App\Http\Controllers\Admin\QuickSightseeingReunionController;
use App\Listeners\NudgeStaffAboutSightingReunion;
use App\Models\AiCreditTransaction;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\ReputationEvent;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\SightingReunionPendingTelegram;
use App\Services\QuickSighting\SightingReunionCredit;
use App\Settings\AiCreditSettings;
use App\Settings\QuickSightingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SightingReunionCredit::class)]
#[CoversClass(QuickSightseeingReunionController::class)]
#[CoversClass(NudgeStaffAboutSightingReunion::class)]
class SightingReunionCreditTest extends TestCase
{
    use DatabaseTransactions;

    private User $sighter;

    private User $staff;

    private SeenPet $seenPet;

    private QuickSightseeing $quickSightseeing;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        AiCreditSettings::fake([...app(AiCreditSettings::class)->toArray(), 'sightingReunionRewardCredits' => 50]);

        $this->sighter = User::factory()->create();
        $this->staff = User::factory()->create();
        Permission::findOrCreate('manage posts');
        Permission::findOrCreate('view form submissions');
        $this->staff->givePermissionTo(['manage posts', 'view form submissions']);

        $this->seenPet = SeenPet::factory()->create(['user_id' => $this->sighter->id, 'status' => PostStatus::ACTIVE->value]);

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

    private function pair(bool $reunited = true): PetSightseeing
    {
        $reunion = $reunited ? ReunitedPet::factory()->create() : null;

        $lostPet = LostPet::factory()->create([
            'status' => $reunited ? PostStatus::REUNITED->value : PostStatus::ACTIVE->value,
            'reunited_pet_id' => $reunion?->id,
            'reunited_at' => $reunited ? now()->subDay() : null,
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $this->seenPet->id,
            'score' => 88,
            'match' => 88,
            'version' => 6,
            'distance' => 2,
            'votes_balance' => 0,
        ]);
    }

    private function credit(): SightingReunionCredit
    {
        return app(SightingReunionCredit::class);
    }

    public function test_confirming_thanks_the_sighter_with_credits_paw_and_bell(): void
    {
        $pair = $this->pair();

        $this->assertTrue($this->credit()->confirm($this->quickSightseeing, $pair, $this->staff));

        $this->seenPet->refresh();
        $this->assertSame($pair->lostPet->reunited_pet_id, $this->seenPet->reunited_pet_id);
        $this->assertSame(PostStatus::REUNITED->value, $this->seenPet->status);

        $this->assertSame(50, (int) AiCreditTransaction::query()
            ->where('subject_type', $this->seenPet->getMorphClass())
            ->where('subject_id', $this->seenPet->id)
            ->sum('amount'));
        $this->assertSame(50, $this->sighter->fresh()->aiCreditWallet?->balance);

        $this->assertTrue(ReputationEvent::query()
            ->where('user_id', $this->sighter->id)
            ->where('signal', ReputationSignal::SightingReunited->value)
            ->whereNull('voided_at')
            ->exists());

        Notification::assertSentTo($this->sighter, InAppNotification::class, fn (InAppNotification $notification): bool => $notification->notificationType === NotificationType::SightingFollowup
            && str_contains($notification->body, '50 créditos'));
    }

    public function test_confirming_twice_rewards_once(): void
    {
        $pair = $this->pair();

        $this->credit()->confirm($this->quickSightseeing, $pair, $this->staff);
        $this->assertFalse($this->credit()->confirm($this->quickSightseeing->fresh(), $this->pair(), $this->staff));

        $this->assertSame(1, AiCreditTransaction::query()->where('subject_type', $this->seenPet->getMorphClass())->where('subject_id', $this->seenPet->id)->count());
    }

    public function test_a_lost_pet_that_is_not_reunited_cannot_be_credited(): void
    {
        $this->assertFalse($this->credit()->confirm($this->quickSightseeing, $this->pair(reunited: false), $this->staff));
        $this->assertNull($this->seenPet->fresh()->reunited_pet_id);
    }

    public function test_a_pair_of_another_sighting_cannot_be_credited(): void
    {
        $other = PetSightseeing::create([
            'lost_pet_id' => LostPet::factory()->create(['reunited_pet_id' => ReunitedPet::factory()->create()->id])->id,
            'seen_pet_id' => SeenPet::factory()->create()->id,
            'score' => 88, 'match' => 88, 'version' => 6, 'distance' => 2,
        ]);

        $this->assertFalse($this->credit()->confirm($this->quickSightseeing, $other, $this->staff));
    }

    public function test_with_reunion_credits_off_it_still_thanks_without_credits(): void
    {
        AiCreditSettings::fake([...app(AiCreditSettings::class)->toArray(), 'sightingReunionRewardCredits' => 0]);

        $this->assertTrue($this->credit()->confirm($this->quickSightseeing, $this->pair(), $this->staff));

        $this->assertSame(0, AiCreditTransaction::query()->where('subject_type', $this->seenPet->getMorphClass())->where('subject_id', $this->seenPet->id)->count());
        Notification::assertSentTo($this->sighter, InAppNotification::class, fn (InAppNotification $notification): bool => ! str_contains($notification->body, 'créditos'));
    }

    public function test_a_banned_sighter_gets_nothing(): void
    {
        $this->sighter->forceFill(['banned_at' => now()])->save();

        $this->assertTrue($this->credit()->confirm($this->quickSightseeing->fresh(), $this->pair(), $this->staff));

        $this->assertSame(0, AiCreditTransaction::query()->where('subject_type', $this->seenPet->getMorphClass())->where('subject_id', $this->seenPet->id)->count());
        Notification::assertNothingSentTo($this->sighter);
    }

    public function test_staff_see_the_candidates_and_confirm_from_the_admin_page(): void
    {
        $pair = $this->pair();
        SighterVerdict::factory()->create([
            'pet_sightseeing_id' => $pair->id,
            'quick_sightseeing_id' => $this->quickSightseeing->id,
            'user_id' => $this->sighter->id,
        ]);

        $this->actingAs($this->staff)
            ->get(route('admin.quick-sightings.show', $this->quickSightseeing->formSubmission))
            ->assertOk()
            ->assertSee('¿Llevó a un reencuentro?')
            ->assertSee('Este avistaje llevó al reencuentro');

        $this->actingAs($this->staff)
            ->post(route('admin.quick-sightings.reunion', [$this->quickSightseeing->formSubmission, $pair]))
            ->assertRedirect(route('admin.quick-sightings.show', $this->quickSightseeing->formSubmission))
            ->assertSessionHas('success');

        $this->assertNotNull($this->seenPet->fresh()->reunited_pet_id);

        $this->actingAs($this->staff)
            ->get(route('admin.quick-sightings.show', $this->quickSightseeing->formSubmission))
            ->assertSee('Este avistaje ya figura en un reencuentro');
    }

    public function test_only_staff_who_manage_posts_can_confirm(): void
    {
        $pair = $this->pair();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.quick-sightings.reunion', [$this->quickSightseeing->formSubmission, $pair]))
            ->assertForbidden();

        $this->assertNull($this->seenPet->fresh()->reunited_pet_id);
    }

    public function test_a_reunion_after_a_this_is_it_nudges_the_team(): void
    {
        $pair = $this->pair();
        SighterVerdict::factory()->create([
            'pet_sightseeing_id' => $pair->id,
            'quick_sightseeing_id' => $this->quickSightseeing->id,
            'user_id' => $this->sighter->id,
        ]);

        (new NudgeStaffAboutSightingReunion)->handle(new PetReunited(ReunitedPet::query()->findOrFail($pair->lostPet->reunited_pet_id), null, null, [$pair->lostPet]));

        Notification::assertSentOnDemandTimes(SightingReunionPendingTelegram::class, 1);
    }

    public function test_a_reunion_without_a_this_is_it_stays_quiet(): void
    {
        $pair = $this->pair();
        SighterVerdict::factory()->notIt()->create([
            'pet_sightseeing_id' => $pair->id,
            'quick_sightseeing_id' => $this->quickSightseeing->id,
            'user_id' => $this->sighter->id,
        ]);

        (new NudgeStaffAboutSightingReunion)->handle(new PetReunited(ReunitedPet::query()->findOrFail($pair->lostPet->reunited_pet_id), null, null, [$pair->lostPet]));

        Notification::assertSentOnDemandTimes(SightingReunionPendingTelegram::class, 0);
    }

    public function test_the_followup_names_the_reunion_credits_when_they_are_enforced(): void
    {
        QuickSightingSettings::fake(['liveFollowupV2' => true, 'delayMinutes' => 5]);
        AiCreditSettings::fake([...app(AiCreditSettings::class)->toArray(), 'enforced' => true, 'sightingReunionRewardCredits' => 50]);

        $this->actingAs($this->sighter)
            ->get(route('submissions.complete', ['token' => $this->quickSightseeing->formSubmission->event_id]))
            ->assertSee('Y te regalamos 50 créditos.');
    }
}
