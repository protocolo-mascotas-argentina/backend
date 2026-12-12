<?php

namespace App\Jobs\Concerns;

use App\Services\Mail\OutboundMail;
use DateTimeInterface;
use Illuminate\Queue\Middleware\RateLimited;

/**
 * Puts a queued job that sends mail under the global outbound email budget.
 */
trait ThrottledByEmailBudget
{
    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited(OutboundMail::LIMITER)];
    }

    /**
     * Retries are time-based on purpose: every over-budget release counts as an
     * attempt, so an attempt ceiling would push a backlog into failed_jobs.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours((int) config('biz.email.retry_hours'));
    }
}
