<?php

namespace Tests\Feature;

use App\Jobs\SendThrottledMailJob;
use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(OutboundMail::class)]
class OutboundMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_queues_the_mail_onto_the_budgeted_queue(): void
    {
        config(['queue.default' => 'redis', 'biz.email.queue' => 'mail']);
        Queue::fake();

        $user = User::factory()->create();

        OutboundMail::send(new WelcomeEmail($user), $user->email);

        Queue::assertPushedOn('mail', SendThrottledMailJob::class, function (SendThrottledMailJob $job) use ($user): bool {
            return $job->to === $user->email && $job->mailable instanceof WelcomeEmail;
        });
    }

    public function test_it_queues_the_mail_on_the_mail_connection_whatever_the_default(): void
    {
        config(['queue.default' => 'database', 'biz.email.connection' => 'redis']);
        Queue::fake();

        $user = User::factory()->create();

        OutboundMail::send(new WelcomeEmail($user), $user->email);
        OutboundMail::sendPriority(new WelcomeEmail($user), $user->email);

        Queue::assertPushed(SendThrottledMailJob::class, 2);
        Queue::assertNotPushed(SendThrottledMailJob::class, fn (SendThrottledMailJob $job): bool => $job->connection !== 'redis');
    }

    public function test_priority_mail_goes_onto_the_priority_queue(): void
    {
        config(['queue.default' => 'redis', 'biz.email.queue' => 'mail', 'biz.email.priority_queue' => 'mail-priority']);
        Queue::fake();

        $user = User::factory()->create();

        OutboundMail::sendPriority(new WelcomeEmail($user), $user->email);

        Queue::assertPushedOn('mail-priority', SendThrottledMailJob::class, fn (SendThrottledMailJob $job): bool => $job->to === $user->email);
        Queue::assertNotPushed(SendThrottledMailJob::class, fn (SendThrottledMailJob $job): bool => $job->queue === 'mail');
    }

    public function test_priority_mail_sends_directly_when_the_queue_is_sync(): void
    {
        config(['queue.default' => 'sync']);
        Queue::fake();
        Mail::fake();

        $user = User::factory()->create();

        OutboundMail::sendPriority(new WelcomeEmail($user), $user->email);

        Queue::assertNothingPushed();
        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_it_keeps_a_null_recipient_for_self_addressed_mailables(): void
    {
        config(['queue.default' => 'redis']);
        Queue::fake();

        $user = User::factory()->create();

        OutboundMail::send(new WelcomeEmail($user));

        Queue::assertPushed(SendThrottledMailJob::class, fn (SendThrottledMailJob $job): bool => $job->to === null);
    }

    /**
     * A released job never runs again on the sync driver, so a throttled send
     * would vanish. The sync path has to bypass the queue entirely.
     */
    public function test_it_sends_directly_when_the_queue_is_sync(): void
    {
        config(['queue.default' => 'sync']);
        Queue::fake();
        Mail::fake();

        $user = User::factory()->create();

        OutboundMail::send(new WelcomeEmail($user), $user->email);

        Queue::assertNothingPushed();
        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_both_limits_count_against_separate_buckets(): void
    {
        $this->assertNotSame(
            OutboundMail::counterFor(OutboundMail::HOURLY_KEY),
            OutboundMail::counterFor(OutboundMail::MINUTE_KEY),
        );
    }
}
