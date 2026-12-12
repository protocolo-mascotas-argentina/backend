<?php

namespace Tests\Feature;

use App\Http\Controllers\API\MailgunWebhookController;
use App\Models\Contact;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MailgunWebhookController::class)]
class MailgunWebhookControllerTest extends TestCase
{
    use DatabaseTransactions;

    private const SIGNING_KEY = 'test-webhook-signing-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mailgun.webhook_signing_key' => self::SIGNING_KEY]);
    }

    public function test_it_blocks_user_and_contact_on_a_permanent_failure(): void
    {
        $user = User::factory()->create(['email' => 'gone@example.com', 'email_bounced_at' => null]);
        $contact = Contact::factory()->create(['email' => 'gone@example.com', 'email_bounced_at' => null]);

        $this->postFailure('gone@example.com')
            ->assertOk()
            ->assertJson(['blocked' => true, 'desisted' => 0]);

        $user->refresh();
        $contact->refresh();
        $this->assertNotNull($user->email_bounced_at);
        $this->assertSame('550: bounce', $user->email_bounce_type);
        $this->assertNotNull($contact->email_bounced_at);
    }

    public function test_it_desists_expired_posts_left_unreachable(): void
    {
        $contact = Contact::factory()->create(['email' => 'expired@example.com', 'email_bounced_at' => null]);
        $expired = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);
        $active = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->postFailure('expired@example.com')
            ->assertOk()
            ->assertJson(['desisted' => 1]);

        $this->assertEquals(PostStatus::DESISTED->value, $expired->refresh()->status);
        $this->assertEquals(PostStatus::ACTIVE->value, $active->refresh()->status);
    }

    public function test_it_keeps_expired_posts_whose_account_email_still_works(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com', 'email_bounced_at' => null]);
        $contact = Contact::factory()->create(['email' => 'contact@example.com', 'email_bounced_at' => null]);
        $post = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => $owner->id,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->postFailure('contact@example.com')->assertOk()->assertJson(['desisted' => 0]);

        $this->assertEquals(PostStatus::EXPIRED->value, $post->refresh()->status);
    }

    public function test_it_desists_even_when_the_address_was_already_blocked(): void
    {
        $contact = Contact::factory()->create(['email' => 'blocked@example.com', 'email_bounced_at' => now()->subWeek()]);
        $post = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->postFailure('blocked@example.com')
            ->assertOk()
            ->assertJson(['blocked' => false, 'desisted' => 1]);

        $this->assertEquals(PostStatus::DESISTED->value, $post->refresh()->status);
    }

    public function test_it_ignores_temporary_failures(): void
    {
        $user = User::factory()->create(['email' => 'temp@example.com', 'email_bounced_at' => null]);

        $this->postFailure('temp@example.com', ['severity' => 'temporary'])
            ->assertOk()
            ->assertJson(['message' => 'Not a permanent failure, ignored']);

        $this->assertNull($user->refresh()->email_bounced_at);
    }

    public function test_it_rejects_a_bad_signature(): void
    {
        $user = User::factory()->create(['email' => 'forged@example.com', 'email_bounced_at' => null]);

        $this->postJson(route('api.mail.permanent-failure'), [
            'signature' => ['timestamp' => time(), 'token' => 'abc', 'signature' => 'not-the-hmac'],
            'event-data' => ['recipient' => 'forged@example.com', 'severity' => 'permanent'],
        ])->assertUnauthorized();

        $this->assertNull($user->refresh()->email_bounced_at);
    }

    public function test_it_rejects_a_stale_signature(): void
    {
        $this->postFailure('stale@example.com', [], time() - 3600)->assertUnauthorized();
    }

    public function test_it_rejects_everything_without_a_signing_key(): void
    {
        config(['services.mailgun.webhook_signing_key' => null]);

        $this->postFailure('any@example.com')->assertUnauthorized();
    }

    public function test_it_requires_a_recipient(): void
    {
        $this->postFailure(null)->assertBadRequest();
    }

    /**
     * @param  array<string, mixed>  $eventOverrides
     */
    private function postFailure(?string $recipient, array $eventOverrides = [], ?int $timestamp = null): TestResponse
    {
        $timestamp ??= time();
        $token = str()->random(50);

        return $this->postJson(route('api.mail.permanent-failure'), [
            'signature' => [
                'timestamp' => $timestamp,
                'token' => $token,
                'signature' => hash_hmac('sha256', $timestamp.$token, self::SIGNING_KEY),
            ],
            'event-data' => array_merge([
                'event' => 'failed',
                'severity' => 'permanent',
                'reason' => 'bounce',
                'recipient' => $recipient,
                'delivery-status' => ['code' => 550],
            ], $eventOverrides),
        ]);
    }
}
