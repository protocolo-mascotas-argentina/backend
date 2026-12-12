<?php

namespace Tests\Feature\API;

use App\Enums\NewsletterAudience;
use App\Enums\NewsletterSubscriptionStatus;
use App\Http\Controllers\API\MailerLiteWebhookController;
use App\Jobs\ApplyMailerLiteSuppressionJob;
use App\Models\NewsletterSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MailerLiteWebhookController::class)]
#[CoversClass(ApplyMailerLiteSuppressionJob::class)]
class MailerLiteWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'wh-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.mailerlite.webhook_secret', self::SECRET);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendEvent(array $payload, ?string $signature = null): TestResponse
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->call(
            'POST',
            route('api.webhooks.mailerlite'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, self::SECRET),
            ],
            $body
        );
    }

    private function subscribedRecord(string $email, NewsletterAudience $audience = NewsletterAudience::Family): NewsletterSubscription
    {
        return NewsletterSubscription::factory()->subscribed()->forAudience($audience)->create([
            'user_id' => User::factory()->create(['email' => $email, 'email_verified_at' => now()])->id,
            'email' => $email,
        ]);
    }

    public function test_a_request_without_a_signature_is_rejected(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.unsubscribed',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ], signature: '')->assertUnauthorized();

        $this->assertSame(NewsletterSubscriptionStatus::Subscribed, $subscription->fresh()->status);
    }

    public function test_a_forged_signature_is_rejected(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.unsubscribed',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ], signature: str_repeat('a', 64))->assertUnauthorized();

        $this->assertSame(NewsletterSubscriptionStatus::Subscribed, $subscription->fresh()->status);
    }

    public function test_requests_are_rejected_when_no_secret_is_configured(): void
    {
        config()->set('services.mailerlite.webhook_secret', null);

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.unsubscribed',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ])->assertUnauthorized();
    }

    public function test_an_unsubscribe_event_revokes_every_audience_for_that_address(): void
    {
        $family = $this->subscribedRecord('ana@example.test');
        $transit = NewsletterSubscription::factory()->subscribed()->forAudience(NewsletterAudience::Transit)->create([
            'user_id' => $family->user_id,
            'email' => 'ana@example.test',
        ]);

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.unsubscribed',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ])->assertAccepted()->assertJsonPath('queued', 1);

        // One job per event, and that single job revokes every audience held by
        // the address.
        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $family->fresh()->status);
        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $transit->fresh()->status);
        $this->assertSame('mailerlite:subscriber.unsubscribed', $family->fresh()->unsubscribe_reason);
    }

    public function test_a_bounce_event_suppresses_the_address(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.bounced',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ])->assertAccepted();

        $this->assertSame(NewsletterSubscriptionStatus::Bounced, $subscription->fresh()->status);
    }

    public function test_a_spam_report_marks_the_address_as_complained(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.spam_reported',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ])->assertAccepted();

        $this->assertSame(NewsletterSubscriptionStatus::Complained, $subscription->fresh()->status);
    }

    public function test_a_single_event_payload_is_accepted(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'type' => 'subscriber.unsubscribed',
            'data' => ['subscriber' => ['email' => 'ana@example.test']],
        ])->assertAccepted();

        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $subscription->fresh()->status);
    }

    public function test_unrelated_events_are_acknowledged_without_changing_anything(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [[
                'type' => 'campaign.sent',
                'data' => ['campaign' => ['id' => '1']],
            ]],
        ])->assertAccepted()->assertJsonPath('queued', 0);

        $this->assertSame(NewsletterSubscriptionStatus::Subscribed, $subscription->fresh()->status);
    }

    public function test_events_for_an_unknown_address_are_ignored(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [[
                'type' => 'subscriber.unsubscribed',
                'data' => ['subscriber' => ['email' => 'someone-else@example.test']],
            ]],
        ])->assertAccepted()->assertJsonPath('queued', 1);

        $this->assertSame(NewsletterSubscriptionStatus::Subscribed, $subscription->fresh()->status);
    }

    public function test_the_endpoint_offloads_the_work_instead_of_suppressing_inline(): void
    {
        Bus::fake();

        $subscription = $this->subscribedRecord('ana@example.test');

        $this->sendEvent([
            'events' => [
                ['type' => 'subscriber.bounced', 'data' => ['subscriber' => ['email' => 'ana@example.test']]],
                ['type' => 'subscriber.unsubscribed', 'data' => ['subscriber' => ['email' => 'otra@example.test']]],
            ],
        ])->assertAccepted()->assertJsonPath('queued', 2);

        // Acknowledging must not wait on the database: MailerLite allows 3s for
        // the whole batch.
        $this->assertSame(NewsletterSubscriptionStatus::Subscribed, $subscription->fresh()->status);

        Bus::assertDispatched(
            ApplyMailerLiteSuppressionJob::class,
            fn (ApplyMailerLiteSuppressionJob $job): bool => $job->email === 'ana@example.test'
                && $job->status === NewsletterSubscriptionStatus::Bounced
                && $job->reason === 'mailerlite:subscriber.bounced'
        );
        Bus::assertDispatchedTimes(ApplyMailerLiteSuppressionJob::class, 2);
    }

    public function test_replaying_an_event_is_harmless(): void
    {
        $subscription = $this->subscribedRecord('ana@example.test');

        $payload = [
            'events' => [[
                'type' => 'subscriber.bounced',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ];

        $this->sendEvent($payload)->assertAccepted();
        $unsubscribedAt = $subscription->fresh()->unsubscribed_at;

        $this->travel(5)->minutes();
        $this->sendEvent($payload)->assertAccepted();

        // MailerLite retries deliveries; a replay must not rewrite the record.
        $this->assertSame(NewsletterSubscriptionStatus::Bounced, $subscription->fresh()->status);
        $this->assertTrue($unsubscribedAt->equalTo($subscription->fresh()->unsubscribed_at));
    }

    public function test_the_webhook_is_exempt_from_the_shared_api_rate_limit(): void
    {
        Bus::fake();

        $payload = [
            'events' => [[
                'type' => 'subscriber.bounced',
                'data' => ['subscriber' => ['email' => 'ana@example.test']],
            ]],
        ];

        // The `api` group allows 60/min per IP. A bounce storm arrives from a
        // small pool of MailerLite IPs, and dropped events are lost for good
        // after three retries.
        for ($i = 0; $i < 65; $i++) {
            $this->sendEvent($payload)->assertAccepted();
        }
    }
}
