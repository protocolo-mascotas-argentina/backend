<?php

namespace Tests\Feature;

use App\Jobs\SendThrottledMailJob;
use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Contracts\Queue\Job as JobContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendThrottledMailJob::class)]
class OutboundMailThrottleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        RateLimiter::clear(OutboundMail::counterFor(OutboundMail::HOURLY_KEY));
        RateLimiter::clear(OutboundMail::counterFor(OutboundMail::MINUTE_KEY));
    }

    public function test_it_sends_while_inside_the_budget(): void
    {
        config(['biz.email.max_per_hour' => 10, 'biz.email.max_per_minute' => 10]);

        $released = $this->runThroughMiddleware($this->job());

        $this->assertFalse($released);
        Mail::assertSent(WelcomeEmail::class);
    }

    public function test_it_releases_instead_of_dropping_once_the_budget_is_spent(): void
    {
        config(['biz.email.max_per_hour' => 10, 'biz.email.max_per_minute' => 1]);

        $this->assertFalse($this->runThroughMiddleware($this->job()));
        $this->assertTrue($this->runThroughMiddleware($this->job()));

        Mail::assertSentCount(1);
    }

    /**
     * Every over-budget release counts as an attempt, so the job has to expire
     * on time rather than on a try count or a backlog lands in failed_jobs.
     */
    public function test_retries_are_time_based(): void
    {
        config(['biz.email.retry_hours' => 24]);

        $this->assertTrue($this->job()->retryUntil()->getTimestamp() > now()->addHours(23)->getTimestamp());
    }

    protected function job(): SendThrottledMailJob
    {
        $user = User::factory()->create();

        return new SendThrottledMailJob(new WelcomeEmail($user), $user->email);
    }

    /**
     * Run the job through its own middleware, reporting whether it released
     * itself back to the queue instead of sending.
     */
    protected function runThroughMiddleware(SendThrottledMailJob $job): bool
    {
        $released = false;

        $queueJob = \Mockery::mock(JobContract::class);
        $queueJob->shouldReceive('release')->andReturnUsing(function () use (&$released): void {
            $released = true;
        });
        $job->setJob($queueJob);

        /** @var RateLimited $middleware */
        $middleware = $job->middleware()[0];
        $middleware->handle($job, fn (SendThrottledMailJob $job) => $job->handle());

        return $released;
    }
}
