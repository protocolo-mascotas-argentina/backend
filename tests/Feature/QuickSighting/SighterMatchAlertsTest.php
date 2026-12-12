<?php

namespace Tests\Feature\QuickSighting;

use App\Enums\NotificationType;
use App\Mail\SighterNewMatch;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\NotificationPreference;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\QuickSighting\SighterMatchAlerts;
use App\Services\QuickSighting\SightingFollowup;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SighterMatchAlerts::class)]
class SighterMatchAlertsTest extends TestCase
{
    use DatabaseTransactions;

    private User $sighter;

    private SeenPet $seenPet;

    private QuickSightseeing $quickSightseeing;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake([...app(MatchingSettings::class)->toArray(), 'matchThreshold' => 80]);
        Notification::fake();
        Mail::fake();

        $this->sighter = User::factory()->create();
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
            'seen_at' => now()->subDay(),
            'linked_post_id' => $this->seenPet->id,
            'linked_post_type' => SeenPet::class,
            'linked_at' => now()->subDay(),
            'scanned_at' => now()->subDay(),
        ]);
    }

    private function pair(int $match = 85): PetSightseeing
    {
        return PetSightseeing::create([
            'lost_pet_id' => LostPet::factory()->create(['status' => PostStatus::ACTIVE->value])->id,
            'seen_pet_id' => $this->seenPet->id,
            'score' => $match,
            'match' => $match,
            'version' => 6,
            'distance' => 3,
            'votes_balance' => 0,
        ]);
    }

    private function alerts(): SighterMatchAlerts
    {
        return app(SighterMatchAlerts::class);
    }

    public function test_a_new_close_look_alike_rings_and_emails_the_sighter_once(): void
    {
        $pair = $this->pair();

        $this->assertTrue($this->alerts()->evaluate($pair));
        $this->assertFalse($this->alerts()->evaluate($pair->fresh()));

        Notification::assertSentToTimes($this->sighter, InAppNotification::class, 1);
        Notification::assertSentTo($this->sighter, InAppNotification::class, fn (InAppNotification $notification): bool => $notification->notificationType === NotificationType::SightingFollowup
            && $notification->url === route('submissions.complete', ['token' => $this->quickSightseeing->formSubmission->event_id]));
        Mail::assertSent(SighterNewMatch::class, 1);
        $this->assertNotNull($pair->fresh()->sighter_notified_at);
        $this->assertNotNull($pair->fresh()->sighter_emailed_at);
    }

    public function test_the_email_goes_out_at_most_once_a_day(): void
    {
        $this->alerts()->evaluate($this->pair());
        $this->alerts()->evaluate($this->pair());

        Notification::assertSentToTimes($this->sighter, InAppNotification::class, 2);
        Mail::assertSent(SighterNewMatch::class, 1);

        $this->travel(25)->hours();
        $this->alerts()->evaluate($this->pair());

        Mail::assertSent(SighterNewMatch::class, 2);
    }

    public function test_a_distant_look_alike_is_not_worth_a_ping(): void
    {
        $pair = $this->pair(match: 70);

        $this->assertFalse($this->alerts()->evaluate($pair));
        $this->assertNull($pair->fresh()->sighter_notified_at);
        Notification::assertNothingSent();
    }

    public function test_nothing_happens_before_the_first_scan_finished(): void
    {
        $this->quickSightseeing->forceFill(['scanned_at' => null])->save();
        $pair = $this->pair();

        $this->assertFalse($this->alerts()->evaluate($pair));
        $this->assertNull($pair->fresh()->sighter_notified_at);
    }

    public function test_the_first_scan_results_were_already_shown_and_never_ping(): void
    {
        $this->quickSightseeing->forceFill(['scanned_at' => null])->save();
        $pair = $this->pair();

        app(SightingFollowup::class)->markScanned($this->seenPet);

        $this->assertNotNull($pair->fresh()->sighter_notified_at);
        $this->assertFalse($this->alerts()->evaluate($pair->fresh()));
        Notification::assertNotSentTo($this->sighter, InAppNotification::class);
    }

    public function test_old_sightings_are_left_alone(): void
    {
        $this->quickSightseeing->forceFill(['seen_at' => now()->subDays(31)])->save();

        $this->assertFalse($this->alerts()->evaluate($this->pair()));
        Notification::assertNothingSent();
    }

    public function test_a_pair_the_sighter_already_answered_is_stamped_silently(): void
    {
        $pair = $this->pair();
        SighterVerdict::factory()->create([
            'pet_sightseeing_id' => $pair->id,
            'quick_sightseeing_id' => $this->quickSightseeing->id,
            'user_id' => $this->sighter->id,
        ]);

        $this->assertFalse($this->alerts()->evaluate($pair));
        $this->assertNotNull($pair->fresh()->sighter_notified_at);
        Notification::assertNothingSent();
    }

    public function test_banned_sighters_hear_nothing(): void
    {
        $this->sighter->forceFill(['banned_at' => now()])->save();

        $this->assertFalse($this->alerts()->evaluate($this->pair()));
        Notification::assertNothingSent();
    }

    public function test_switching_the_type_off_stops_bell_and_email(): void
    {
        NotificationPreference::query()->create([
            'user_id' => $this->sighter->id,
            'type' => NotificationType::SightingFollowup->value,
            'enabled' => false,
            'muted' => false,
        ]);

        $this->alerts()->evaluate($this->pair());

        Notification::assertNotSentTo($this->sighter, InAppNotification::class);
        Mail::assertNotSent(SighterNewMatch::class);
    }

    public function test_the_email_carries_no_contact_details(): void
    {
        $pair = $this->pair();
        $pair->lostPet->contact?->forceFill(['mobile' => '11 9999 8888', 'email' => 'familia@test.com'])->save();

        $this->alerts()->evaluate($pair);

        Mail::assertSent(SighterNewMatch::class, function (SighterNewMatch $mail): bool {
            $html = $mail->render();

            return ! str_contains($html, '11 9999 8888') && ! str_contains($html, 'familia@test.com');
        });
    }
}
