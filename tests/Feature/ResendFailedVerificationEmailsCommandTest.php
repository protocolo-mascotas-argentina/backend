<?php

namespace Tests\Feature;

use App\Console\Commands\ResendFailedVerificationEmails;
use App\Jobs\SendThrottledMailJob;
use App\Mail\PendingEmail;
use App\Mail\WelcomeEmail;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ResendFailedVerificationEmails::class)]
class ResendFailedVerificationEmailsCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Queue::fake();
    }

    public function test_it_sends_a_fresh_verification_email_and_forgets_the_failed_job(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->logFailedMail(new WelcomeEmail($user), $user->email);

        $this->artisan('app:resend-failed-verification-emails')
            ->expectsOutputToContain("Resending to {$user->email}")
            ->assertSuccessful();

        Queue::assertPushedOn('mail-priority', SendThrottledMailJob::class, function (SendThrottledMailJob $job) use ($user): bool {
            return $job->mailable instanceof WelcomeEmail && $job->mailable->user->is($user);
        });
        $this->assertCount(0, $this->failer()->all());
    }

    public function test_a_user_with_several_failed_emails_gets_only_one(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->logFailedMail(new WelcomeEmail($user), $user->email);
        $this->logFailedMail(new WelcomeEmail($user), $user->email);

        $this->artisan('app:resend-failed-verification-emails')->assertSuccessful();

        Queue::assertPushed(SendThrottledMailJob::class, 1);
        $this->assertCount(0, $this->failer()->all());
    }

    public function test_it_skips_users_who_no_longer_need_or_cannot_receive_it(): void
    {
        $verified = User::factory()->create(['email_verified_at' => now()]);
        $bounced = User::factory()->create(['email_verified_at' => null, 'email_bounced_at' => now()]);
        $banned = User::factory()->create(['email_verified_at' => null, 'banned_at' => now()]);

        foreach ([$verified, $bounced, $banned] as $user) {
            $this->logFailedMail(new WelcomeEmail($user), $user->email);
        }

        $this->artisan('app:resend-failed-verification-emails')
            ->expectsOutputToContain('Skipped 3')
            ->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertCount(0, $this->failer()->all());
    }

    public function test_it_forgets_failed_jobs_for_deleted_users(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->logFailedMail(new WelcomeEmail($user), $user->email);
        $user->forceDelete();

        $this->artisan('app:resend-failed-verification-emails')->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertCount(0, $this->failer()->all());
    }

    public function test_it_leaves_other_failed_mail_alone(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->logFailedMail(new PendingEmail($user), $user->email);

        $this->artisan('app:resend-failed-verification-emails')->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertCount(1, $this->failer()->all());
    }

    public function test_dry_run_neither_sends_nor_forgets(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->logFailedMail(new WelcomeEmail($user), $user->email);

        $this->artisan('app:resend-failed-verification-emails', ['--dry-run' => true])
            ->expectsOutputToContain("[dry-run] Resending to {$user->email}")
            ->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertCount(1, $this->failer()->all());
    }

    public function test_since_ignores_jobs_that_failed_earlier(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->logFailedMail(new WelcomeEmail($user), $user->email);

        $this->artisan('app:resend-failed-verification-emails', ['--since' => now()->addDay()->toDateString()])
            ->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertCount(1, $this->failer()->all());
    }

    protected function logFailedMail(Mailable $mailable, string $to): void
    {
        $job = new SendThrottledMailJob($mailable, $to);

        $payload = json_encode([
            'uuid' => (string) str()->uuid(),
            'displayName' => SendThrottledMailJob::class,
            'data' => [
                'commandName' => SendThrottledMailJob::class,
                'command' => serialize($job),
            ],
        ]);

        $this->failer()->log('database', 'mail-priority', $payload, new Exception('retryUntil exceeded'));
    }

    protected function failer(): FailedJobProviderInterface
    {
        return app(FailedJobProviderInterface::class);
    }
}
