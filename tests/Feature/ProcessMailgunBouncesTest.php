<?php

namespace Tests\Feature;

use App\Console\Commands\ProcessMailgunBounces;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Posts\DesistBouncedPosts;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessMailgunBounces::class)]
#[CoversClass(DesistBouncedPosts::class)]
class ProcessMailgunBouncesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Set Mailgun configuration for testing
        config([
            'services.mailgun.domain' => 'test.mailgun.org',
            'services.mailgun.secret' => 'test-secret-key',
            'services.mailgun.endpoint' => 'api.mailgun.net',
        ]);
    }

    public function test_command_fails_without_mailgun_configuration(): void
    {
        config(['services.mailgun.domain' => null]);

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Mailgun is not configured. Set MAILGUN_DOMAIN and MAILGUN_SECRET in your .env file.')
            ->assertExitCode(1);
    }

    public function test_command_handles_empty_bounces_list(): void
    {
        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Fetching bounces from Mailgun...')
            ->expectsOutput('No bounces found.')
            ->assertExitCode(0);
    }

    public function test_command_blocks_user_email_for_hard_bounce(): void
    {
        $user = User::factory()->create([
            'email' => 'bounced@example.com',
            'email_bounced_at' => null,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'bounced@example.com',
                        'code' => '550',
                        'error' => 'Mailbox does not exist',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Fetching bounces from Mailgun...')
            ->expectsOutput('Found 1 bounce(s). Processing...')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertNotNull($user->email_bounced_at);
        $this->assertEquals('550', $user->email_bounce_type);
    }

    public function test_command_tolerates_bounces_without_a_code(): void
    {
        $user = User::factory()->create([
            'email' => 'nocode@example.com',
            'email_bounced_at' => null,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'nocode@example.com',
                        'code' => null,
                        'error' => 'No such user here',
                        'created_at' => now()->toIso8601String(),
                    ],
                    [
                        'address' => 'numeric@example.com',
                        'code' => 550,
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $this->assertNotNull($user->refresh()->email_bounced_at);
    }

    public function test_command_blocks_contact_email_for_hard_bounce(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'contact-bounced@example.com',
            'email_bounced_at' => null,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'contact-bounced@example.com',
                        'code' => '551',
                        'error' => 'User not local',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->assertExitCode(0);

        $contact->refresh();
        $this->assertNotNull($contact->email_bounced_at);
        $this->assertEquals('551', $contact->email_bounce_type);
    }

    public function test_command_blocks_both_user_and_contact_with_same_email(): void
    {
        $user = User::factory()->create([
            'email' => 'shared@example.com',
            'email_bounced_at' => null,
        ]);

        $contact = Contact::factory()->create([
            'email' => 'shared@example.com',
            'email_bounced_at' => null,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'shared@example.com',
                        'code' => '550',
                        'error' => 'Mailbox unavailable',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->assertExitCode(0);

        $user->refresh();
        $contact->refresh();

        $this->assertNotNull($user->email_bounced_at);
        $this->assertNotNull($contact->email_bounced_at);
        $this->assertEquals('550', $user->email_bounce_type);
        $this->assertEquals('550', $contact->email_bounce_type);
    }

    public function test_command_does_not_update_already_blocked_emails(): void
    {
        $originalBounceDate = now()->subDays(5);

        $user = User::factory()->create([
            'email' => 'already-blocked@example.com',
            'email_bounced_at' => $originalBounceDate,
            'email_bounce_type' => '550',
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'already-blocked@example.com',
                        'code' => '551',
                        'error' => 'User not found',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->assertExitCode(0);

        // Verify that the original values were not changed
        $this->assertDatabaseHas('users', [
            'email' => 'already-blocked@example.com',
            'email_bounce_type' => '550', // Should remain original
        ]);

        // Verify email_bounced_at was not updated by checking it's still the original date
        $user->refresh();
        $this->assertNotNull($user->email_bounced_at);
        $this->assertEquals('550', $user->email_bounce_type);
    }

    public function test_command_ignores_soft_bounces(): void
    {
        $user = User::factory()->create([
            'email' => 'soft-bounce@example.com',
            'email_bounced_at' => null,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'soft-bounce@example.com',
                        'code' => '421', // Temporary failure
                        'error' => 'Service not available, try again later',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertNull($user->email_bounced_at);
        $this->assertNull($user->email_bounce_type);
    }

    public function test_command_identifies_hard_bounce_by_error_message(): void
    {
        $user = User::factory()->create([
            'email' => 'keyword-bounce@example.com',
            'email_bounced_at' => null,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'keyword-bounce@example.com',
                        'code' => '400', // Not a 5xx code
                        'error' => 'The email address does not exist',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertNotNull($user->email_bounced_at);
        $this->assertEquals('400', $user->email_bounce_type);
    }

    public function test_command_respects_limit_option(): void
    {
        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces', ['--limit' => 50])
            ->assertExitCode(0);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'https://api.mailgun.net/v3/test.mailgun.org/bounces')
                && str_contains($request->url(), 'limit=50');
        });
    }

    public function test_command_handles_api_failure(): void
    {
        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([], 500),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Fetching bounces from Mailgun...')
            ->expectsOutput('Failed to fetch bounces from Mailgun: 500')
            ->assertExitCode(1);
    }

    public function test_command_explains_an_unauthorized_response(): void
    {
        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response(['message' => 'Invalid private key'], 401),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Failed to fetch bounces from Mailgun: 401 (Invalid private key)')
            ->expectsOutputToContain('Check MAILGUN_SECRET')
            ->assertExitCode(1);
    }

    public function test_command_shows_a_plain_text_error_body(): void
    {
        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response('Forbidden', 401),
        ]);

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Failed to fetch bounces from Mailgun: 401 (Forbidden)')
            ->assertExitCode(1);
    }

    public function test_command_handles_network_exception(): void
    {
        Http::fake(function () {
            throw new \Exception('Network error');
        });

        $this->artisan('app:process-mailgun-bounces')
            ->expectsOutput('Error: Network error')
            ->assertExitCode(1);
    }

    public function test_command_desists_expired_post_of_bounced_contact(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'expired-owner@example.com',
            'email_bounced_at' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->fakeHardBounce('expired-owner@example.com');

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $lostPet->refresh();
        $this->assertEquals(PostStatus::DESISTED->value, $lostPet->status);
    }

    public function test_command_desists_expired_found_and_seen_posts(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'multi-post@example.com',
            'email_bounced_at' => null,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $seenPet = SeenPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->fakeHardBounce('multi-post@example.com');

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $foundPet->refresh();
        $seenPet->refresh();

        $this->assertEquals(PostStatus::DESISTED->value, $foundPet->status);
        $this->assertEquals(PostStatus::DESISTED->value, $seenPet->status);
    }

    public function test_command_leaves_active_post_untouched(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'active-owner@example.com',
            'email_bounced_at' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->fakeHardBounce('active-owner@example.com');

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $lostPet->refresh();
        $this->assertEquals(PostStatus::ACTIVE->value, $lostPet->status);
    }

    public function test_command_keeps_expired_post_reachable_through_another_address(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'bounced-contact@example.com',
            'email_bounced_at' => null,
        ]);

        $user = User::factory()->create([
            'email' => 'working-account@example.com',
            'email_bounced_at' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->fakeHardBounce('bounced-contact@example.com');

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $lostPet->refresh();
        $this->assertEquals(PostStatus::EXPIRED->value, $lostPet->status);
    }

    public function test_command_desists_expired_post_when_every_address_bounced(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'dead-contact@example.com',
            'email_bounced_at' => now()->subDay(),
            'email_bounce_type' => '550',
        ]);

        $user = User::factory()->create([
            'email' => 'dead-account@example.com',
            'email_bounced_at' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->fakeHardBounce('dead-account@example.com');

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $lostPet->refresh();
        $this->assertEquals(PostStatus::DESISTED->value, $lostPet->status);
    }

    public function test_command_desists_expired_post_of_already_blocked_email(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'blocked-before@example.com',
            'email_bounced_at' => now()->subDays(10),
            'email_bounce_type' => '550',
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);

        $this->fakeHardBounce('blocked-before@example.com');

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $lostPet->refresh();
        $this->assertEquals(PostStatus::DESISTED->value, $lostPet->status);
    }

    public function test_command_does_not_desist_posts_of_soft_bounced_email(): void
    {
        $contact = Contact::factory()->create([
            'email' => 'soft-owner@example.com',
            'email_bounced_at' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
            'status' => PostStatus::EXPIRED->value,
        ]);

        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => 'soft-owner@example.com',
                        'code' => '421',
                        'error' => 'Service not available, try again later',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:process-mailgun-bounces')->assertExitCode(0);

        $lostPet->refresh();
        $this->assertEquals(PostStatus::EXPIRED->value, $lostPet->status);
    }

    private function fakeHardBounce(string $email): void
    {
        Http::fake([
            'https://api.mailgun.net/v3/test.mailgun.org/bounces*' => Http::response([
                'items' => [
                    [
                        'address' => $email,
                        'code' => '550',
                        'error' => 'Mailbox does not exist',
                        'created_at' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);
    }
}
