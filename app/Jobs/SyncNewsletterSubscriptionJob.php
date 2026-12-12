<?php

namespace App\Jobs;

use App\Models\NewsletterSubscription;
use App\Services\Newsletter\MailerLiteException;
use App\Services\Newsletter\NewsletterSubscriptionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pushes one consent record to MailerLite. Kept out of the request cycle so a
 * slow or down provider never blocks a user saving their preferences — the
 * local record is already authoritative by the time this runs.
 */
class SyncNewsletterSubscriptionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 300, 900];

    public function __construct(public readonly int $subscriptionId) {}

    public function handle(NewsletterSubscriptionService $subscriptions): void
    {
        $subscription = NewsletterSubscription::with('user')->find($this->subscriptionId);

        if ($subscription === null) {
            return;
        }

        $subscriptions->push($subscription);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Newsletter subscription sync failed', [
            'subscription_id' => $this->subscriptionId,
            'error' => $exception->getMessage(),
            'status' => $exception instanceof MailerLiteException ? $exception->status : null,
            'body' => $exception instanceof MailerLiteException ? $exception->body : null,
        ]);

        NewsletterSubscription::query()
            ->whereKey($this->subscriptionId)
            ->update(['sync_error' => substr($exception->getMessage(), 0, 1000)]);
    }
}
