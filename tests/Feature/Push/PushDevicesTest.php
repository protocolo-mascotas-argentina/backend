<?php

namespace Tests\Feature\Push;

use App\Enums\NotificationType;
use App\Enums\PushDeliveryStatus;
use App\Http\Controllers\PushSubscriptionsController;
use App\Listeners\ForgetPushSubscriptionOnLogout;
use App\Listeners\PushInboxRecipients;
use App\Listeners\RecordPushReports;
use App\Models\PushDelivery;
use App\Models\User;
use App\Notifications\PushNotification;
use App\Services\Inbox\Inbox;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\PushSubscription;
use NotificationChannels\WebPush\WebPushChannel;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(PushSubscriptionsController::class)]
#[CoversClass(ForgetPushSubscriptionOnLogout::class)]
#[CoversClass(PushInboxRecipients::class)]
#[CoversClass(RecordPushReports::class)]
class PushDevicesTest extends TestCase
{
    use BuildsInboxThreads;
    use PushTestHelpers;
    use RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/device-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureVapid();
        $this->switchPush(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'endpoint' => self::ENDPOINT,
            'keys' => ['p256dh' => 'p256dh-key', 'auth' => 'auth-token'],
            'content_encoding' => 'aes128gcm',
        ], $overrides);
    }

    public function test_subscribing_saves_this_device_and_remembers_it_in_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('push.subscriptions.store'), $this->payload())
            ->assertOk()
            ->assertJson(['subscribed' => true])
            ->assertSessionHas(PushSubscriptionsController::SESSION_ENDPOINT, self::ENDPOINT);

        $this->assertSame([self::ENDPOINT], $user->pushSubscriptions()->pluck('endpoint')->all());
    }

    public function test_subscribing_is_refused_while_push_is_off_for_the_community(): void
    {
        $this->switchPush(false);

        $this->actingAs(User::factory()->create())
            ->postJson(route('push.subscriptions.store'), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_guests_cannot_subscribe(): void
    {
        $this->postJson(route('push.subscriptions.store'), $this->payload())->assertUnauthorized();
    }

    public function test_only_https_endpoints_are_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('push.subscriptions.store'), $this->payload(['endpoint' => 'http://example.com/push']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('endpoint');
    }

    public function test_a_page_load_refresh_never_subscribes_a_browser_that_belongs_to_nobody_here(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('push.subscriptions.store'), $this->payload(['refresh' => true]))
            ->assertOk()
            ->assertJson(['subscribed' => false]);

        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_a_page_load_refresh_never_moves_another_accounts_device(): void
    {
        $previous = User::factory()->create();
        $this->subscribe($previous);

        $this->actingAs(User::factory()->create())
            ->postJson(route('push.subscriptions.store'), $this->payload(['refresh' => true]))
            ->assertJson(['subscribed' => false]);

        $this->assertSame(1, $previous->pushSubscriptions()->count());
    }

    public function test_a_page_load_refresh_updates_rotated_keys_on_an_own_device(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);

        $this->actingAs($user)
            ->postJson(route('push.subscriptions.store'), $this->payload(['refresh' => true, 'keys' => ['p256dh' => 'new-key', 'auth' => 'new-auth']]))
            ->assertJson(['subscribed' => true]);

        $this->assertSame('new-key', $user->pushSubscriptions()->sole()->public_key);
    }

    public function test_subscribing_on_a_browser_another_account_used_moves_it_to_the_new_account(): void
    {
        $previous = User::factory()->create();
        $this->subscribe($previous);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('push.subscriptions.store'), $this->payload())->assertOk();

        $this->assertSame(0, $previous->pushSubscriptions()->count());
        $this->assertSame(1, $user->pushSubscriptions()->count());
    }

    public function test_unsubscribing_drops_only_this_device(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);
        $this->subscribe($user, 'device-2');

        $this->actingAs($user)
            ->deleteJson(route('push.subscriptions.destroy'), ['endpoint' => self::ENDPOINT])
            ->assertOk()
            ->assertJson(['subscribed' => false]);

        $this->assertSame(['https://fcm.googleapis.com/fcm/send/device-2'], $user->pushSubscriptions()->pluck('endpoint')->all());
    }

    public function test_unsubscribing_cannot_touch_someone_elses_device(): void
    {
        $owner = User::factory()->create();
        $this->subscribe($owner);

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('push.subscriptions.destroy'), ['endpoint' => self::ENDPOINT])
            ->assertOk();

        $this->assertSame(1, $owner->pushSubscriptions()->count());
    }

    public function test_logging_out_drops_the_device_this_session_subscribed(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user, 'other-device');

        $this->actingAs($user)->postJson(route('push.subscriptions.store'), $this->payload())->assertOk();
        $this->post(route('logout'))->assertRedirect();

        $this->assertSame(['https://fcm.googleapis.com/fcm/send/other-device'], $user->pushSubscriptions()->pluck('endpoint')->all());
    }

    public function test_tapping_a_push_counts_the_click_marks_the_bell_read_and_opens_the_target(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => $bellId = '0b9a3f4e-1c2d-4e5f-8a9b-0c1d2e3f4a5b',
            'type' => 'App\\Notifications\\InAppNotification',
            'data' => ['type' => NotificationType::MatchDetected->value, 'title' => 'Posible similitud para revisar', 'body' => null, 'url' => '/comparar/5'],
        ]);
        $delivery = PushDelivery::factory()->for($user)->sent()->create(['notification_id' => $bellId, 'url' => '/comparar/5']);

        $this->actingAs($user)->get(route('push.open', $delivery))->assertRedirect('/comparar/5');

        $this->assertNotNull($delivery->fresh()->clicked_at);
        $this->assertNotNull($user->notifications()->find($bellId)->read_at);
    }

    public function test_a_push_link_never_redirects_off_site(): void
    {
        $user = User::factory()->create();
        $delivery = PushDelivery::factory()->for($user)->sent()->create(['url' => 'https://evil.example/phish']);

        $this->actingAs($user)->get(route('push.open', $delivery))->assertRedirect(route('notifications.index'));
    }

    public function test_someone_elses_push_link_is_not_found(): void
    {
        $delivery = PushDelivery::factory()->sent()->create();

        $this->actingAs(User::factory()->create())->get(route('push.open', $delivery))->assertNotFound();
        $this->assertNull($delivery->fresh()->clicked_at);
    }

    public function test_a_new_inbox_message_pushes_the_other_side_without_its_text(): void
    {
        Mail::fake();
        Notification::fake();
        [$conversation, $owner, $finder] = $this->postThread();
        $this->subscribe($owner);

        app(Inbox::class)->send($conversation, $finder, 'Mi teléfono es 11 5555 5555');

        Notification::assertSentTo($owner, PushNotification::class, fn (PushNotification $push): bool => $push->title === 'Tenés un mensaje nuevo'
            && ! str_contains((string) $push->body, '5555'));
        Notification::assertNotSentTo($finder, PushNotification::class);

        $delivery = PushDelivery::query()->sole();
        $this->assertSame('msg-'.$conversation->id, $delivery->tag);
        $this->assertNull($delivery->notification_id);
        $this->assertSame(route('inbox.show', $conversation), $delivery->url);
    }

    public function test_message_push_answers_to_its_own_switch_not_to_the_message_email_switch(): void
    {
        Mail::fake();
        Notification::fake();
        [$conversation, $owner, $finder] = $this->postThread();
        $this->subscribe($owner);
        $owner->notificationPreferences()->create(['type' => NotificationType::PostMessage, 'enabled' => false, 'muted' => false, 'push' => null]);

        app(Inbox::class)->send($conversation, $finder, 'Hola');
        Notification::assertSentTo($owner, PushNotification::class);

        $owner->notificationPreferences()->update(['enabled' => true, 'push' => false]);
        app(Inbox::class)->send($conversation, $finder, 'Hola de nuevo');
        Notification::assertSentToTimes($owner, PushNotification::class, 1);
    }

    public function test_push_service_answers_become_the_delivery_counters(): void
    {
        $user = User::factory()->create();
        $delivery = PushDelivery::factory()->for($user)->create();
        $notification = new PushNotification($delivery->id, 'Hola');

        $request = new PsrRequest('POST', self::ENDPOINT);
        event(new NotificationSent($user, $notification, WebPushChannel::class, [
            new MessageSentReport($request, new PsrResponse(201), true),
            new MessageSentReport($request, new PsrResponse(410), false, 'Gone'),
            new MessageSentReport($request, new PsrResponse(500), false, 'Boom'),
        ]));

        $delivery->refresh();
        $this->assertSame(PushDeliveryStatus::Sent, $delivery->status);
        $this->assertSame([1, 1, 1], [$delivery->devices_sent, $delivery->devices_expired, $delivery->devices_failed]);
    }

    public function test_a_push_no_device_accepted_is_marked_failed(): void
    {
        $user = User::factory()->create();
        $delivery = PushDelivery::factory()->for($user)->create();

        event(new NotificationSent($user, new PushNotification($delivery->id, 'Hola'), WebPushChannel::class, [
            new MessageSentReport(new PsrRequest('POST', self::ENDPOINT), new PsrResponse(404), false, 'Not found'),
        ]));

        $this->assertSame(PushDeliveryStatus::Failed, $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->devices_expired);
    }

    public function test_a_refusal_keeps_the_status_and_body_the_push_service_answered(): void
    {
        $user = User::factory()->create();
        $delivery = PushDelivery::factory()->for($user)->create();

        event(new NotificationSent($user, new PushNotification($delivery->id, 'Hola'), WebPushChannel::class, [
            new MessageSentReport(new PsrRequest('POST', self::ENDPOINT), new PsrResponse(403, [], 'invalid JWT provided'), false, 'Forbidden'),
        ]));

        $this->assertSame('403 · Forbidden · invalid JWT provided', $delivery->fresh()->failure_reason);
    }

    public function test_a_job_that_dies_before_sending_leaves_the_reason_on_the_delivery(): void
    {
        $delivery = PushDelivery::factory()->create();

        (new PushNotification($delivery->id, 'Hola'))->failed(new \ErrorException('[VAPID] Private key should be 32 bytes long'));

        $delivery->refresh();
        $this->assertSame(PushDeliveryStatus::Failed, $delivery->status);
        $this->assertSame('ErrorException: [VAPID] Private key should be 32 bytes long', $delivery->failure_reason);
    }
}
