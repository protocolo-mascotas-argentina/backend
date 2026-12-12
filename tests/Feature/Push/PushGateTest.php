<?php

namespace Tests\Feature\Push;

use App\Enums\NotificationType;
use App\Enums\PushDeliveryStatus;
use App\Models\PushDelivery;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\PushNotification;
use App\Services\Notifications\UserNotifier;
use App\Services\Push\PushGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PushGate::class)]
#[CoversClass(UserNotifier::class)]
class PushGateTest extends TestCase
{
    use PushTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->configureVapid();
        $this->switchPush(true);
    }

    private function bell(User $user, NotificationType $type = NotificationType::MatchDetected, string $url = '/comparar/12'): bool
    {
        return app(UserNotifier::class)->send($user, $type, 'Posible similitud para revisar', 'Revisá la comparación.', $url);
    }

    public function test_a_bell_item_also_queues_a_push_that_points_at_the_same_bell_row(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->assertTrue($this->bell($user));

        $bellId = null;
        Notification::assertSentTo($user, InAppNotification::class, function (InAppNotification $notification) use (&$bellId): bool {
            $bellId = $notification->id;

            return true;
        });

        $delivery = PushDelivery::query()->sole();
        $this->assertSame($bellId, $delivery->notification_id);
        $this->assertSame(PushDeliveryStatus::Queued, $delivery->status);
        $this->assertSame('/comparar/12', $delivery->url);

        Notification::assertSentTo($user, PushNotification::class, fn (PushNotification $push): bool => $push->deliveryId === $delivery->id
            && $push->title === 'Posible similitud para revisar');
    }

    public function test_nothing_is_pushed_while_the_switch_is_off_for_the_community(): void
    {
        $this->switchPush(false);
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->bell($user);

        $this->assertSame(0, PushDelivery::query()->count());
        Notification::assertNotSentTo($user, PushNotification::class);
    }

    public function test_staff_receive_pushes_while_the_switch_is_off(): void
    {
        $this->switchPush(false);
        $staff = $this->staff();
        $this->subscribe($staff);

        $this->bell($staff);

        Notification::assertSentTo($staff, PushNotification::class);
    }

    public function test_nothing_is_offered_or_pushed_without_vapid_keys(): void
    {
        config(['webpush.vapid.public_key' => null]);
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->bell($user);

        $this->assertFalse(app(PushGate::class)->isAvailableFor($user));
        $this->assertSame(0, PushDelivery::query()->count());
    }

    public function test_accounts_without_devices_get_the_bell_only(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($this->bell($user));

        $this->assertSame(0, PushDelivery::query()->count());
        Notification::assertNotSentTo($user, PushNotification::class);
    }

    public function test_types_that_do_not_push_by_default_stay_in_the_bell(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->bell($user, NotificationType::Reputation);

        Notification::assertSentTo($user, InAppNotification::class);
        Notification::assertNotSentTo($user, PushNotification::class);
    }

    public function test_a_person_can_turn_push_on_for_a_quiet_type_and_off_for_an_urgent_one(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);
        $user->notificationPreferences()->create(['type' => NotificationType::Reputation, 'enabled' => true, 'muted' => false, 'push' => true]);
        $user->notificationPreferences()->create(['type' => NotificationType::MatchDetected, 'enabled' => true, 'muted' => false, 'push' => false]);

        $this->bell($user, NotificationType::Reputation, '/perfil');
        $this->bell($user, NotificationType::MatchDetected);

        $this->assertSame([NotificationType::Reputation], PushDelivery::query()->pluck('type')->all());
    }

    public function test_a_muted_bell_type_never_pushes_even_if_push_is_on(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);
        $user->notificationPreferences()->create(['type' => NotificationType::MatchDetected, 'enabled' => true, 'muted' => true, 'push' => true]);

        $this->bell($user);

        Notification::assertSentTo($user, InAppNotification::class);
        Notification::assertNotSentTo($user, PushNotification::class);
    }

    public function test_past_the_hourly_cap_pushes_are_recorded_as_capped_and_never_sent(): void
    {
        $this->switchPush(true, 2);
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->bell($user, url: '/comparar/1');
        $this->bell($user, url: '/comparar/2');
        $this->bell($user, url: '/comparar/3');

        $this->assertSame(
            [PushDeliveryStatus::Queued, PushDeliveryStatus::Queued, PushDeliveryStatus::Capped],
            PushDelivery::query()->orderBy('id')->pluck('status')->all(),
        );
        Notification::assertSentToTimes($user, PushNotification::class, 2);
    }

    public function test_pushes_older_than_an_hour_no_longer_count_against_the_cap(): void
    {
        $this->switchPush(true, 1);
        $user = User::factory()->create();
        $this->subscribe($user);
        PushDelivery::factory()->for($user)->sent()->create(['created_at' => now()->subMinutes(61)]);

        $this->bell($user);

        $this->assertSame(PushDeliveryStatus::Queued, PushDelivery::query()->latest('id')->first()->status);
    }

    public function test_pushes_about_the_same_target_share_a_tag_so_the_newer_replaces_the_older(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->bell($user, url: 'https://misionmascota.com.ar/comparar/7');
        $this->bell($user, url: '/comparar/7');
        $this->bell($user, url: '/comparar/8');

        $tags = PushDelivery::query()->orderBy('id')->pluck('tag')->all();
        $this->assertSame($tags[0], $tags[1]);
        $this->assertNotSame($tags[1], $tags[2]);
        $this->assertStringStartsWith('match_detected-', $tags[0]);
    }

    public function test_a_disabled_bell_type_neither_writes_the_bell_nor_pushes(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);
        $user->notificationPreferences()->create(['type' => NotificationType::MatchDetected, 'enabled' => false, 'muted' => false, 'push' => true]);

        $this->assertFalse($this->bell($user));

        Notification::assertNothingSentTo($user);
    }

    public function test_the_push_payload_carries_the_tag_and_a_tap_link_through_the_click_counter(): void
    {
        $user = User::factory()->create();
        $delivery = PushDelivery::factory()->for($user)->create(['tag' => 'match_detected-abc']);

        $message = (new PushNotification($delivery->id, 'Posible similitud para revisar', 'Revisá la comparación.'))
            ->toWebPush($user, new PushNotification($delivery->id, 'x'))
            ->toArray();

        $this->assertSame('Posible similitud para revisar', $message['title']);
        $this->assertSame('Revisá la comparación.', $message['body']);
        $this->assertSame('match_detected-abc', $message['tag']);
        $this->assertSame(route('push.open', $delivery), $message['data']['url']);
    }

    public function test_a_queued_push_whose_delivery_was_pruned_is_dropped(): void
    {
        $user = User::factory()->create();

        $this->assertFalse((new PushNotification(999999, 'x'))->shouldSend($user, 'webpush'));
    }
}
