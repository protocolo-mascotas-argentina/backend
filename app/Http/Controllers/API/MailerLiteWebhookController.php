<?php

namespace App\Http\Controllers\API;

use App\Enums\NewsletterSubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\ApplyMailerLiteSuppressionJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives MailerLite subscriber events so local consent records stay truthful
 * when someone unsubscribes from an email footer, hard-bounces, or reports a
 * campaign as spam. Without this, our table would keep claiming consent that
 * MailerLite has already revoked.
 *
 * MailerLite expects a 2XX within 3 seconds and delivers events batched, so the
 * work is handed to {@see ApplyMailerLiteSuppressionJob} and this endpoint only
 * parses and acknowledges. Unknown event types are acknowledged too — erroring
 * on them would burn MailerLite's three retries for nothing.
 */
class MailerLiteWebhookController extends Controller
{
    /**
     * MailerLite event type => local suppression status.
     */
    private const EVENT_STATUS_MAP = [
        'subscriber.unsubscribed' => NewsletterSubscriptionStatus::Unsubscribed,
        'subscriber.deleted' => NewsletterSubscriptionStatus::Unsubscribed,
        'subscriber.bounced' => NewsletterSubscriptionStatus::Bounced,
        'subscriber.spam_reported' => NewsletterSubscriptionStatus::Complained,
    ];

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->signatureMatches($request)) {
            Log::warning('MailerLite webhook signature verification failed', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $queued = 0;

        foreach ($this->events($request) as $event) {
            $type = (string) ($event['type'] ?? '');
            $email = (string) ($event['data']['subscriber']['email'] ?? $event['data']['email'] ?? '');
            $status = self::EVENT_STATUS_MAP[$type] ?? null;

            if ($status === null || $email === '') {
                continue;
            }

            ApplyMailerLiteSuppressionJob::dispatch($email, $status, 'mailerlite:'.$type);
            $queued++;
        }

        return response()->json(['message' => 'Accepted', 'queued' => $queued], 202);
    }

    /**
     * Normalise both the batched ({"events": [...]}) and single-event payload
     * shapes into one list.
     *
     * @return array<int, array<string, mixed>>
     */
    private function events(Request $request): array
    {
        $events = $request->input('events');

        if (is_array($events)) {
            return $events;
        }

        return $request->has('type') ? [$request->all()] : [];
    }

    private function signatureMatches(Request $request): bool
    {
        $secret = (string) config('services.mailerlite.webhook_secret');

        if ($secret === '') {
            Log::warning('MailerLite webhook secret not configured; rejecting request');

            return false;
        }

        $provided = (string) $request->header('Signature', '');

        if ($provided === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $provided);
    }
}
