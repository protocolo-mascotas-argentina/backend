<?php

namespace App\Listeners;

use App\Enums\PushDeliveryStatus;
use App\Models\PushDelivery;
use App\Notifications\PushNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Minishlink\WebPush\MessageSentReport;

/**
 * Turns the push services' answers into the delivery's counters. Expired
 * subscriptions are already deleted by the channel; here they are only counted.
 */
class RecordPushReports
{
    public function handle(NotificationSent $event): void
    {
        if (! $event->notification instanceof PushNotification) {
            return;
        }

        $delivery = PushDelivery::query()->find($event->notification->deliveryId);

        if (! $delivery instanceof PushDelivery) {
            return;
        }

        $sent = 0;
        $failed = 0;
        $expired = 0;
        $reason = null;

        foreach ((array) $event->response as $report) {
            if (! $report instanceof MessageSentReport) {
                continue;
            }

            if ($report->isSuccess()) {
                $sent++;

                continue;
            }

            if ($report->isSubscriptionExpired()) {
                $expired++;
            } else {
                $failed++;
            }

            $reason ??= $this->describe($report);
        }

        $delivery->update([
            'status' => $sent > 0 ? PushDeliveryStatus::Sent : PushDeliveryStatus::Failed,
            'devices_sent' => $sent,
            'devices_failed' => $failed,
            'devices_expired' => $expired,
            'failure_reason' => $reason === null ? null : PushDelivery::shortReason($reason),
        ]);
    }

    /**
     * "403 · Forbidden · <body>" — the status and body are what tell a VAPID
     * mismatch (401/403) from an expired device (404/410).
     */
    private function describe(MessageSentReport $report): string
    {
        $response = $report->getResponse();

        return collect([
            $response?->getStatusCode(),
            $report->getReason(),
            $response === null ? null : mb_substr(trim((string) $response->getBody()), 0, 200),
        ])->filter(fn ($part): bool => filled($part))->implode(' · ');
    }
}
