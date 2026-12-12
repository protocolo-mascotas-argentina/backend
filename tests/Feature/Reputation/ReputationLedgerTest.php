<?php

namespace Tests\Feature\Reputation;

use App\Enums\NotificationType;
use App\Enums\ReputationLevel;
use App\Enums\ReputationSignal;
use App\Mail\ReputationRestrictedNotice;
use App\Models\Profile;
use App\Models\ReputationEvent;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\UserBlock;
use App\Notifications\InAppNotification;
use App\Notifications\ReputationRestrictedTelegram;
use App\Services\Reputation\ReputationCollector;
use App\Services\Reputation\ReputationLedger;
use App\Services\Reputation\ReputationScorer;
use App\Settings\ReputationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReputationLedger::class)]
#[CoversClass(ReputationScorer::class)]
#[CoversClass(ReputationCollector::class)]
class ReputationLedgerTest extends TestCase
{
    use RefreshDatabase;

    private ReputationLedger $ledger;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '-100123']);
        $this->ledger = app(ReputationLedger::class);
    }

    public function test_a_new_account_with_only_a_verified_email_stays_neutral(): void
    {
        $user = User::factory()->create();

        $this->ledger->rebuildUser($user);

        $this->assertSame(ReputationLevel::Neutral, $user->fresh()->reputation_level);
        $this->assertNotNull($user->fresh()->reputation_level_at);
        $this->assertDatabaseHas('reputation_events', ['user_id' => $user->id, 'signal' => ReputationSignal::EmailVerified->value, 'actor_id' => null]);
    }

    public function test_small_contributions_earn_the_bronze_paw(): void
    {
        $user = User::factory()->create();
        SeenPet::factory()->count(4)->create(['user_id' => $user->id]);

        $this->ledger->rebuildUser($user);

        $this->assertSame(ReputationLevel::Bronze, $user->fresh()->reputation_level);
        $this->assertSame(5, $user->fresh()->reputation_score, 'The score is cached to order lists.');
    }

    public function test_rebuilding_twice_adds_nothing(): void
    {
        $user = User::factory()->create();
        SeenPet::factory()->count(2)->create(['user_id' => $user->id]);

        $this->ledger->rebuildUser($user);
        $count = ReputationEvent::query()->count();
        $this->ledger->rebuildUser($user);

        $this->assertSame($count, ReputationEvent::query()->count());
    }

    public function test_an_event_whose_source_is_gone_is_voided_and_comes_back_with_it(): void
    {
        $user = User::factory()->create();
        $this->ledger->rebuildUser($user);

        $user->forceFill(['email_verified_at' => null])->save();
        $this->ledger->rebuildUser($user);

        $event = ReputationEvent::query()->where('signal', ReputationSignal::EmailVerified)->sole();
        $this->assertTrue($event->isVoided());
        $this->assertSame(ReputationLedger::SOURCE_GONE, $event->void_reason);

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->ledger->rebuildUser($user);

        $this->assertFalse($event->fresh()->isVoided());
    }

    public function test_confirmed_collaboration_on_an_old_enough_account_earns_silver_and_meeting_in_person_gold(): void
    {
        app(ReputationSettings::class)->fill(['silverScore' => 10])->save();
        $staff = User::factory()->create();
        $user = $this->oldUser();
        $this->ledger->rebuildUser($user);

        $this->ledger->record($user, ReputationSignal::CommunityActive, $staff, 'Ayuda todos los días en el grupo.');
        $this->assertSame(ReputationLevel::Silver, $user->fresh()->reputation_level);

        $this->ledger->record($user, ReputationSignal::InPerson, $staff, 'Vino a la charla de noviembre.');
        $this->assertSame(ReputationLevel::Gold, $user->fresh()->reputation_level);
    }

    public function test_a_young_account_waits_for_silver(): void
    {
        app(ReputationSettings::class)->fill(['silverScore' => 10])->save();
        $user = User::factory()->create();

        $this->ledger->record($user, ReputationSignal::CommunityActive, User::factory()->create(), 'Activa en el grupo.');

        $this->assertSame(ReputationLevel::Bronze, $user->fresh()->reputation_level);
    }

    public function test_meeting_in_person_alone_is_not_gold(): void
    {
        $user = $this->oldUser();

        $this->ledger->record($user, ReputationSignal::InPerson, User::factory()->create(), 'La conocimos en una caminata.');

        $this->assertSame(ReputationLevel::Bronze, $user->fresh()->reputation_level);
    }

    public function test_a_staff_decided_negative_restricts_and_tells_the_person_and_the_team(): void
    {
        $user = User::factory()->create();
        $this->ledger->rebuildUser($user);

        $this->ledger->record($user, ReputationSignal::FraudulentPost, User::factory()->create(), 'Aviso falso pidiendo plata.');

        $this->assertSame(ReputationLevel::Restricted, $user->fresh()->reputation_level);
        Mail::assertSent(ReputationRestrictedNotice::class, fn ($mail) => $mail->hasTo($user->email));
        Notification::assertSentOnDemand(ReputationRestrictedTelegram::class);
        Notification::assertSentTo($user, InAppNotification::class, fn (InAppNotification $notification): bool => $notification->notificationType === NotificationType::Reputation);
    }

    public function test_crowd_blocks_alone_never_restrict(): void
    {
        app(ReputationSettings::class)->fill(['restrictedScore' => -1, 'blockedByThreshold' => 2])->save();
        $user = User::factory()->unverified()->create();
        UserBlock::create(['blocker_id' => User::factory()->create()->id, 'blocked_id' => $user->id]);
        UserBlock::create(['blocker_id' => User::factory()->create()->id, 'blocked_id' => $user->id]);

        $this->ledger->rebuildUser($user);

        $standing = app(ReputationScorer::class)->standing($user->fresh());
        $this->assertSame(-3, $standing->score);
        $this->assertSame(ReputationLevel::Neutral, $standing->level);
        $this->assertDatabaseHas('reputation_events', ['user_id' => $user->id, 'signal' => ReputationSignal::BlockedByMany->value]);
    }

    public function test_old_positives_fade_but_permanent_negatives_stay(): void
    {
        $staff = User::factory()->create();
        $user = User::factory()->unverified()->create();
        $this->ledger->record($user, ReputationSignal::SearchWalk, $staff, 'Caminata');
        $this->ledger->record($user, ReputationSignal::SpamPosts, $staff, 'Spam', permanent: true);

        $this->travel(25)->months();

        $standing = app(ReputationScorer::class)->standing($user->fresh());
        $this->assertSame(-3, $standing->score);
    }

    public function test_signals_count_up_to_their_cap(): void
    {
        $user = User::factory()->unverified()->create();
        SeenPet::factory()->count(7)->create(['user_id' => $user->id]);

        $this->ledger->rebuildUser($user);

        $standing = app(ReputationScorer::class)->standing($user->fresh());
        $this->assertSame(5, $standing->score);
        $this->assertCount(5, $standing->countedEventIds);
        $this->assertSame(7, ReputationEvent::query()->where('signal', ReputationSignal::SightingReported)->count());
    }

    public function test_a_pin_overrides_the_ledger_until_it_expires(): void
    {
        $staff = User::factory()->create();
        $user = User::factory()->create();

        $this->ledger->pin($user, ReputationLevel::Silver, $staff, 'Rescatista conocida', now()->addDay());
        $this->assertSame(ReputationLevel::Silver, $user->fresh()->reputation_level);

        $this->travel(2)->days();
        $this->ledger->refresh($user->fresh());

        $this->assertSame(ReputationLevel::Neutral, $user->fresh()->reputation_level);
        $this->assertDatabaseCount('reputation_pins', 0);
    }

    public function test_unpinning_hands_the_level_back_to_the_ledger(): void
    {
        $staff = User::factory()->create();
        $user = User::factory()->create();
        $this->ledger->pin($user, ReputationLevel::Restricted, $staff, 'En revisión');

        $this->ledger->unpin($user->fresh(), $staff);

        $this->assertSame(ReputationLevel::Neutral, $user->fresh()->reputation_level);
    }

    public function test_voiding_an_event_removes_its_weight_and_keeps_the_trace(): void
    {
        $staff = User::factory()->create();
        $user = User::factory()->create();
        $event = $this->ledger->record($user, ReputationSignal::FraudulentPost, $staff, 'Error de carga');

        $this->ledger->void($event, $staff, 'Era otra cuenta');

        $this->assertSame(ReputationLevel::Neutral, $user->fresh()->reputation_level);
        $this->assertSame($staff->id, $event->fresh()->voided_by);
        $this->assertDatabaseHas('activity_log', ['subject_id' => $user->id, 'description' => 'anuló en la reputación: Publicación falsa o fraudulenta']);
    }

    public function test_going_up_rings_the_bell_but_a_silent_rebuild_does_not(): void
    {
        $quiet = User::factory()->create();
        SeenPet::factory()->count(4)->create(['user_id' => $quiet->id]);
        $this->ledger->rebuildUser($quiet, notify: false);

        $loud = User::factory()->create();
        SeenPet::factory()->count(4)->create(['user_id' => $loud->id]);
        $this->ledger->rebuildUser($loud);

        Notification::assertNotSentTo($quiet, InAppNotification::class);
        Notification::assertSentTo($loud, InAppNotification::class, fn (InAppNotification $notification): bool => $notification->notificationType === NotificationType::Reputation);
    }

    public function test_the_legacy_verified_flag_becomes_a_confirmed_signal(): void
    {
        $user = User::factory()->create();
        Profile::query()->create(['user_id' => $user->id, 'name' => 'Ana', 'lastname' => 'Pérez', 'is_verified' => true]);

        $this->ledger->rebuildUser($user);

        $this->assertTrue(app(ReputationScorer::class)->standing($user->fresh())->hasConfirmedSignal);
    }

    public function test_the_command_rebuilds_every_account(): void
    {
        $users = User::factory()->count(3)->create();

        $this->artisan('app:rebuild-reputation', ['--silent' => true])->assertSuccessful();

        foreach ($users as $user) {
            $this->assertNotNull($user->fresh()->reputation_level_at);
        }
    }

    private function oldUser(): User
    {
        return User::factory()->create(['created_at' => now()->subYear()]);
    }
}
