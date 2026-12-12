<?php

namespace App\Jobs;

use App\Enums\NewsletterSubscriptionStatus;
use App\Services\Newsletter\NewsletterSubscriptionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies one MailerLite suppression event to the local consent records.
 *
 * Queued so the webhook can acknowledge inside MailerLite's 3-second budget
 * even when events arrive batched. Carries the raw email because the event may
 * concern an address whose account no longer exists.
 *
 * Safe to replay: {@see NewsletterSubscriptionService::suppress()} skips rows
 * that already hold the target status, so MailerLite's retries are harmless.
 */
class ApplyMailerLiteSuppressionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly string $email,
        public readonly NewsletterSubscriptionStatus $status,
        public readonly string $reason,
    ) {}

    public function handle(NewsletterSubscriptionService $subscriptions): void
    {
        $applied = $subscriptions->suppress($this->email, $this->status, $this->reason);

        if ($applied > 0) {
            Log::info('Applied MailerLite suppression', [
                'status' => $this->status->value,
                'reason' => $this->reason,
                'records' => $applied,
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Failed to apply MailerLite suppression', [
            'status' => $this->status->value,
            'reason' => $this->reason,
            'error' => $exception->getMessage(),
        ]);
    }
}
