<?php

namespace App\Jobs;

use App\Services\Newsletter\MailerLiteClient;
use App\Settings\NewsletterSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Erases an address from MailerLite after account deletion.
 *
 * Carries the raw email rather than a model id on purpose: deleting the user
 * cascades the consent records away, so by the time this runs there may be
 * nothing left to look up.
 */
class ForgetNewsletterSubscriberJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 300, 900];

    public function __construct(public readonly string $email) {}

    public function handle(MailerLiteClient $client, NewsletterSettings $settings): void
    {
        if (! $settings->enabled || ! $client->isConfigured()) {
            return;
        }

        $subscriberId = $client->findSubscriber($this->email)['id'] ?? null;

        if ($subscriberId === null) {
            return;
        }

        $client->forget((string) $subscriberId);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Failed to erase newsletter subscriber from MailerLite', [
            'error' => $exception->getMessage(),
        ]);
    }
}
