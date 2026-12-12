<?php

namespace Tests\Feature;

use App\Enums\NewsletterAudience;
use App\Jobs\ForgetNewsletterSubscriberJob;
use App\Jobs\SyncNewsletterSubscriptionJob;
use App\Models\NewsletterSubscription;
use App\Models\User;
use App\Services\Newsletter\MailerLiteClient;
use App\Services\Newsletter\MailerLiteException;
use App\Services\Newsletter\NewsletterSubscriptionService;
use App\Settings\NewsletterSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NewsletterSubscriptionService::class)]
#[CoversClass(SyncNewsletterSubscriptionJob::class)]
class NewsletterMailerLiteSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        NewsletterSettings::fake([
            'enabled' => true,
            'familyGroupId' => '111',
            'transitGroupId' => '222',
            'moderatorGroupId' => '333',
        ]);

        config()->set('services.mailerlite.token', 'test-token');
        config()->set('services.mailerlite.base_url', 'https://connect.mailerlite.com/api');

        Http::preventStrayRequests();
    }

    private function subscription(array $attributes = []): NewsletterSubscription
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'name' => 'Ana']);

        return NewsletterSubscription::factory()->subscribed()->create(array_merge([
            'user_id' => $user->id,
            'email' => $user->email,
        ], $attributes));
    }

    public function test_a_confirmed_subscription_is_pushed_as_an_active_subscriber_in_the_mapped_group(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers' => Http::response(['data' => ['id' => '99001']], 201),
        ]);

        $subscription = $this->subscription(['consent_ip' => '190.1.2.3']);

        app(SyncNewsletterSubscriptionJob::class, ['subscriptionId' => $subscription->id])
            ->handle(app(NewsletterSubscriptionService::class));

        Http::assertSent(function (Request $request) use ($subscription): bool {
            return $request->url() === 'https://connect.mailerlite.com/api/subscribers'
                && $request->method() === 'POST'
                && $request['email'] === $subscription->email
                && $request['status'] === 'active'
                && $request['groups'] === ['111']
                && $request['optin_ip'] === '190.1.2.3'
                && $request->hasHeader('Authorization', 'Bearer test-token');
        });

        $subscription->refresh();

        $this->assertSame('99001', $subscription->mailerlite_subscriber_id);
        $this->assertNotNull($subscription->synced_at);
        $this->assertNull($subscription->sync_error);
    }

    public function test_an_opt_out_removes_the_group_and_unsubscribes_when_no_audience_remains(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers/99001/groups/111' => Http::response([], 204),
            'connect.mailerlite.com/api/subscribers/99001' => Http::response(['data' => ['id' => '99001']], 200),
        ]);

        $subscription = $this->subscription(['mailerlite_subscriber_id' => '99001']);
        app(NewsletterSubscriptionService::class)->optOut($subscription->user, NewsletterAudience::Family, 'user_preference');

        app(SyncNewsletterSubscriptionJob::class, ['subscriptionId' => $subscription->id])
            ->handle(app(NewsletterSubscriptionService::class));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && $request->url() === 'https://connect.mailerlite.com/api/subscribers/99001/groups/111');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request->url() === 'https://connect.mailerlite.com/api/subscribers/99001'
            && $request['status'] === 'unsubscribed');
    }

    public function test_an_opt_out_keeps_the_subscriber_active_when_another_audience_still_has_consent(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers/99001/groups/111' => Http::response([], 204),
            'connect.mailerlite.com/api/subscribers/99001' => Http::response(['data' => ['id' => '99001']], 200),
        ]);

        $subscription = $this->subscription(['mailerlite_subscriber_id' => '99001']);

        NewsletterSubscription::factory()->subscribed()->forAudience(NewsletterAudience::Transit)->create([
            'user_id' => $subscription->user_id,
            'email' => $subscription->email,
        ]);

        app(NewsletterSubscriptionService::class)->optOut($subscription->user, NewsletterAudience::Family, 'user_preference');

        app(SyncNewsletterSubscriptionJob::class, ['subscriptionId' => $subscription->id])
            ->handle(app(NewsletterSubscriptionService::class));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE');
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'PUT');
    }

    public function test_a_pending_subscription_is_never_pushed_as_active(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers/*' => Http::response([], 404),
        ]);

        $subscription = NewsletterSubscription::factory()->create([
            'user_id' => User::factory()->create(['email_verified_at' => now()])->id,
        ]);

        app(NewsletterSubscriptionService::class)->push($subscription);

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://connect.mailerlite.com/api/subscribers');
    }

    public function test_nothing_is_pushed_while_the_integration_is_disabled(): void
    {
        NewsletterSettings::fake([
            'enabled' => false,
            'familyGroupId' => '111',
            'transitGroupId' => '222',
            'moderatorGroupId' => '333',
        ]);

        $subscription = $this->subscription();

        app(NewsletterSubscriptionService::class)->push($subscription);

        Http::assertNothingSent();
    }

    public function test_pushing_an_audience_without_a_mapped_group_fails_loudly(): void
    {
        NewsletterSettings::fake([
            'enabled' => true,
            'familyGroupId' => null,
            'transitGroupId' => '222',
            'moderatorGroupId' => '333',
        ]);

        $subscription = $this->subscription();

        $this->expectException(MailerLiteException::class);

        app(NewsletterSubscriptionService::class)->push($subscription);
    }

    public function test_a_failed_sync_is_recorded_on_the_subscription(): void
    {
        $subscription = $this->subscription();

        $job = app(SyncNewsletterSubscriptionJob::class, ['subscriptionId' => $subscription->id]);
        $job->failed(new MailerLiteException('MailerLite devolvió 500'));

        $this->assertStringContainsString('MailerLite devolvió 500', $subscription->fresh()->sync_error);
    }

    public function test_a_refused_push_carries_mailerlite_explanation_in_the_exception_message(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers' => Http::response(['message' => 'Your account is not approved yet.'], 403),
        ]);

        $subscription = $this->subscription();

        try {
            app(NewsletterSubscriptionService::class)->push($subscription);
            $this->fail('Expected a MailerLiteException.');
        } catch (MailerLiteException $exception) {
            $this->assertStringContainsString('(HTTP 403): {"message":"Your account is not approved yet."}', $exception->getMessage());
            $this->assertSame(403, $exception->status);
        }
    }

    public function test_an_html_firewall_rejection_is_reduced_to_its_text(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers' => Http::response(
                '<html><head><title>403 Forbidden</title></head><body><h1>Access denied</h1><p>Your IP has been blocked.</p></body></html>',
                403,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $subscription = $this->subscription();

        try {
            app(NewsletterSubscriptionService::class)->push($subscription);
            $this->fail('Expected a MailerLiteException.');
        } catch (MailerLiteException $exception) {
            $this->assertStringContainsString('(HTTP 403): 403 Forbidden Access denied Your IP has been blocked.', $exception->getMessage());
            $this->assertStringNotContainsString('<', $exception->getMessage());
        }
    }

    public function test_a_long_error_body_is_truncated_in_the_message_but_kept_whole_on_the_exception(): void
    {
        $body = str_repeat('x', 2000);

        Http::fake([
            'connect.mailerlite.com/api/subscribers' => Http::response($body, 403),
        ]);

        $subscription = $this->subscription();

        try {
            app(NewsletterSubscriptionService::class)->push($subscription);
            $this->fail('Expected a MailerLiteException.');
        } catch (MailerLiteException $exception) {
            $this->assertLessThan(700, mb_strlen($exception->getMessage()));
            $this->assertSame($body, $exception->body);
        }
    }

    public function test_a_failed_sync_logs_the_mailerlite_status_and_body(): void
    {
        Log::spy();

        $subscription = $this->subscription();

        $job = app(SyncNewsletterSubscriptionJob::class, ['subscriptionId' => $subscription->id]);
        $job->failed(new MailerLiteException('No se pudo sincronizar (HTTP 403)', 403, '{"message":"Forbidden"}'));

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'Newsletter subscription sync failed'
                && $context['status'] === 403
                && $context['body'] === '{"message":"Forbidden"}'
        );
    }

    public function test_the_erasure_job_forgets_the_subscriber_in_mailerlite(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers/ana%40example.test' => Http::response(['data' => ['id' => '99001']], 200),
            'connect.mailerlite.com/api/subscribers/99001/forget' => Http::response(['data' => []], 200),
        ]);

        app(ForgetNewsletterSubscriberJob::class, ['email' => 'ana@example.test'])
            ->handle(app(MailerLiteClient::class), app(NewsletterSettings::class));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://connect.mailerlite.com/api/subscribers/99001/forget');
    }

    public function test_the_erasure_job_is_a_no_op_for_an_unknown_address(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers/*' => Http::response([], 404),
        ]);

        app(ForgetNewsletterSubscriberJob::class, ['email' => 'nobody@example.test'])
            ->handle(app(MailerLiteClient::class), app(NewsletterSettings::class));

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/forget'));
    }

    public function test_a_bounced_user_is_removed_instead_of_pushed(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/subscribers/99001/groups/111' => Http::response([], 204),
            'connect.mailerlite.com/api/subscribers/99001' => Http::response(['data' => ['id' => '99001']], 200),
        ]);

        $subscription = $this->subscription(['mailerlite_subscriber_id' => '99001']);
        $subscription->user->forceFill(['email_bounced_at' => now()])->save();

        app(NewsletterSubscriptionService::class)->push($subscription->fresh());

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE');
    }
}
