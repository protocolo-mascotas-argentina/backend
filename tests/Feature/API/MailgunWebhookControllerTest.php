<?php

namespace Tests\Feature\API;

use App\Http\Controllers\API\MailgunWebhookController;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MailgunWebhookController::class)]
class MailgunWebhookControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected string $signingKey = 'test-signing-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        // Set webhook signing key for testing
        config(['services.mailgun.webhook_signing_key' => $this->signingKey]);
    }

    /**
     * Generate a valid Mailgun webhook signature
     */
    protected function generateSignature(int $timestamp, string $token): string
    {
        return hash_hmac('sha256', $timestamp.$token, $this->signingKey);
    }

    /**
     * Create a valid webhook payload
     */
    protected function createWebhookPayload(array $overrides = []): array
    {
        $timestamp = $overrides['signature']['timestamp'] ?? time();
        $token = $overrides['signature']['token'] ?? bin2hex(random_bytes(25));
        $signature = $overrides['signature']['signature'] ?? $this->generateSignature($timestamp, $token);

        $defaultPayload = [
            'signature' => [
                'timestamp' => $timestamp,
                'token' => $token,
                'signature' => $signature,
            ],
            'event-data' => [
                'event' => 'failed',
                'severity' => 'permanent',
                'recipient' => 'bounced@example.com',
                'reason' => 'bounce',
                'delivery-status' => [
                    'code' => 550,
                    'message' => 'Mailbox does not exist',
                ],
            ],
        ];

        // Merge event-data separately to avoid nested array issues
        if (isset($overrides['event-data'])) {
            $defaultPayload['event-data'] = array_merge($defaultPayload['event-data'], $overrides['event-data']);
            unset($overrides['event-data']);
        }

        if (isset($overrides['signature'])) {
            unset($overrides['signature']);
        }

        return array_merge($defaultPayload, $overrides);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $payload = $this->createWebhookPayload();
        $payload['signature']['signature'] = 'invalid-signature';

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Invalid signature']);
    }

    public function test_webhook_rejects_missing_signature(): void
    {
        $payload = [
            'event-data' => [
                'recipient' => 'test@example.com',
                'severity' => 'permanent',
            ],
        ];

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Invalid signature']);
    }

    public function test_webhook_rejects_old_timestamp(): void
    {
        $oldTimestamp = time() - 1000; // 16+ minutes ago
        $token = bin2hex(random_bytes(25));
        $signature = $this->generateSignature($oldTimestamp, $token);

        $payload = $this->createWebhookPayload([
            'signature' => [
                'timestamp' => $oldTimestamp,
                'token' => $token,
                'signature' => $signature,
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Invalid signature']);
    }

    public function test_webhook_ignores_non_permanent_failures(): void
    {
        $payload = $this->createWebhookPayload([
            'event-data' => [
                'severity' => 'temporary',
                'recipient' => 'temp@example.com',
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Not a permanent failure, ignored']);
    }

    public function test_webhook_blocks_user_email_on_permanent_failure(): void
    {
        $user = User::factory()->create([
            'email' => 'bounced@example.com',
            'email_bounced_at' => null,
        ]);

        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => 'bounced@example.com',
                'severity' => 'permanent',
                'reason' => 'bounce',
                'delivery-status' => [
                    'code' => 550,
                ],
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Permanent failure processed',
                'email' => 'bounced@example.com',
                'blocked' => true,
            ]);

        $user->refresh();
        $this->assertNotNull($user->email_bounced_at);
        $this->assertEquals('550: bounce', $user->email_bounce_type);
    }

    public function test_webhook_blocks_contact_email_on_permanent_failure(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'contact-bounced@example.com',
            'email_bounced_at' => null,
        ]);

        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => 'contact-bounced@example.com',
                'severity' => 'permanent',
                'reason' => 'generic',
                'delivery-status' => [
                    'code' => 551,
                ],
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(200);

        $contact->refresh();
        $this->assertNotNull($contact->email_bounced_at);
        $this->assertEquals('551: generic', $contact->email_bounce_type);
    }

    public function test_webhook_blocks_both_user_and_contact_with_same_email(): void
    {
        $user = User::factory()->create([
            'email' => 'shared@example.com',
            'email_bounced_at' => null,
        ]);

        $contact = Contact::factory()->create([
            'email' => 'shared@example.com',
            'email_bounced_at' => null,
        ]);

        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => 'shared@example.com',
                'severity' => 'permanent',
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(200)
            ->assertJson(['blocked' => true]);

        $user->refresh();
        $contact->refresh();

        $this->assertNotNull($user->email_bounced_at);
        $this->assertNotNull($contact->email_bounced_at);
    }

    public function test_webhook_does_not_update_already_blocked_emails(): void
    {
        $originalBounceDate = now()->subDays(5);

        $user = User::factory()->create([
            'email' => 'already-blocked@example.com',
            'email_bounced_at' => $originalBounceDate,
            'email_bounce_type' => '550: original',
        ]);

        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => 'already-blocked@example.com',
                'severity' => 'permanent',
                'reason' => 'new-reason',
                'delivery-status' => [
                    'code' => 551,
                ],
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(200)
            ->assertJson(['blocked' => false]);

        $this->assertDatabaseHas('users', [
            'email' => 'already-blocked@example.com',
            'email_bounce_type' => '550: original',
        ]);
    }

    public function test_webhook_handles_missing_email_address(): void
    {
        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => null,
                'severity' => 'permanent',
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(400)
            ->assertJson(['error' => 'No email address provided']);
    }

    public function test_webhook_handles_missing_code(): void
    {
        $user = User::factory()->create([
            'email' => 'no-code@example.com',
            'email_bounced_at' => null,
        ]);

        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => 'no-code@example.com',
                'severity' => 'permanent',
                'reason' => 'bounce',
                'delivery-status' => [
                    'code' => null,
                ],
            ],
        ]);

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(200);

        $user->refresh();
        $this->assertNotNull($user->email_bounced_at);
        $this->assertEquals('bounce', $user->email_bounce_type);
    }

    public function test_webhook_logs_successful_processing(): void
    {
        Log::spy();

        $payload = $this->createWebhookPayload([
            'event-data' => [
                'recipient' => 'log-test@example.com',
                'severity' => 'permanent',
            ],
        ]);

        $this->postJson('/api/mail/permanent-failure', $payload);

        Log::shouldHaveReceived('info')
            ->once()
            ->with('Mailgun permanent failure processed', \Mockery::on(function ($context) {
                return $context['email'] === 'log-test@example.com'
                    && $context['blocked'] === false;
            }));
    }

    public function test_webhook_fails_without_signing_key(): void
    {
        config(['services.mailgun.webhook_signing_key' => null]);

        Log::spy();

        $payload = $this->createWebhookPayload();

        $response = $this->postJson('/api/mail/permanent-failure', $payload);

        $response->assertStatus(401);

        Log::shouldHaveReceived('error')
            ->once()
            ->with('Mailgun webhook signing key not configured');

        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Mailgun webhook signature verification failed', \Mockery::any());
    }
}
