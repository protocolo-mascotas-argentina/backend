<?php

namespace Tests\Feature;

use App\Console\Commands\SendPendingVerificationEmails;
use App\Jobs\SendThrottledMailJob;
use App\Mail\WelcomeEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendPendingVerificationEmails::class)]
class SendPendingVerificationEmailsCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Queue::fake();
        User::query()->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function test_it_sends_a_verification_email_to_each_pending_user(): void
    {
        $first = User::factory()->create(['email_verified_at' => null]);
        $second = User::factory()->create(['email_verified_at' => null]);

        $this->artisan('app:send-pending-verification-emails')
            ->expectsOutputToContain("Sending to {$first->email}")
            ->expectsOutputToContain("Sending to {$second->email}")
            ->expectsOutputToContain('Sent 2 verification email(s).')
            ->assertSuccessful();

        Queue::assertPushedOn('mail-priority', SendThrottledMailJob::class, function (SendThrottledMailJob $job) use ($first): bool {
            return $job->mailable instanceof WelcomeEmail && $job->mailable->user->is($first);
        });
        Queue::assertPushed(SendThrottledMailJob::class, 2);
    }

    public function test_it_skips_users_who_no_longer_need_or_cannot_receive_it(): void
    {
        User::factory()->create(['email_verified_at' => now()]);
        User::factory()->create(['email_verified_at' => null, 'email_bounced_at' => now()]);
        User::factory()->create(['email_verified_at' => null, 'banned_at' => now()]);
        User::factory()->create(['email_verified_at' => null, 'anonymized_at' => now()]);
        User::factory()->create(['email_verified_at' => null])->delete();

        $this->artisan('app:send-pending-verification-emails')
            ->expectsOutputToContain('Sent 0 verification email(s).')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_except_skips_exact_emails_and_wildcard_patterns_case_insensitively(): void
    {
        User::factory()->create(['email_verified_at' => null, 'email' => 'Skip.Me@Example.org']);
        User::factory()->create(['email_verified_at' => null, 'email' => 'anyone@spam.test']);
        $kept = User::factory()->create(['email_verified_at' => null, 'email' => 'keep@example.org']);

        $this->artisan('app:send-pending-verification-emails', ['--except' => ['skip.me@example.org', '*@SPAM.test']])
            ->expectsOutputToContain("Sending to {$kept->email}")
            ->doesntExpectOutputToContain('Sending to anyone@spam.test')
            ->expectsOutputToContain('Excluded 2 by --except.')
            ->assertSuccessful();

        Queue::assertPushed(SendThrottledMailJob::class, 1);
    }

    public function test_since_ignores_users_registered_earlier(): void
    {
        User::factory()->create(['email_verified_at' => null, 'created_at' => now()->subMonth()]);
        $recent = User::factory()->create(['email_verified_at' => null]);

        $this->artisan('app:send-pending-verification-emails', ['--since' => now()->subDay()->toDateString()])
            ->expectsOutputToContain("Sending to {$recent->email}")
            ->assertSuccessful();

        Queue::assertPushed(SendThrottledMailJob::class, 1);
    }

    public function test_limit_caps_how_many_are_sent(): void
    {
        User::factory()->count(3)->create(['email_verified_at' => null]);

        $this->artisan('app:send-pending-verification-emails', ['--limit' => 2])
            ->expectsOutputToContain('Sent 2 verification email(s).')
            ->assertSuccessful();

        Queue::assertPushed(SendThrottledMailJob::class, 2);
    }

    public function test_dry_run_sends_nothing(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->artisan('app:send-pending-verification-emails', ['--dry-run' => true])
            ->expectsOutputToContain("[dry-run] Sending to {$user->email}")
            ->expectsOutputToContain('Would send 1 verification email(s).')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }
}
