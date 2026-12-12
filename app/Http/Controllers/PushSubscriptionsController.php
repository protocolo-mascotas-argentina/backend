<?php

namespace App\Http\Controllers;

use App\Http\Requests\Push\DestroyPushSubscriptionRequest;
use App\Http\Requests\Push\StorePushSubscriptionRequest;
use App\Models\PushDelivery;
use App\Services\Notifications\NotificationCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use NotificationChannels\WebPush\PushSubscription;

/**
 * The device side of Web Push: subscribing this browser, dropping it, and
 * the tap on a push, which counts the click and marks the bell item read.
 */
class PushSubscriptionsController extends Controller
{
    /**
     * The endpoint this session subscribed, so logging out can drop it.
     */
    public const SESSION_ENDPOINT = 'push_endpoint';

    /**
     * A plain save subscribes this device. A refresh (sent on page loads to
     * keep rotated keys current) only touches an endpoint that already belongs
     * to this account, so a shared browser never subscribes someone silently.
     */
    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        $user = $request->user();
        $endpoint = (string) $request->validated('endpoint');

        if ($request->boolean('refresh')) {
            $existing = PushSubscription::findByEndpoint($endpoint);

            if (! $existing instanceof PushSubscription || ! $user->ownsPushSubscription($existing)) {
                return response()->json(['subscribed' => false]);
            }
        }

        $user->updatePushSubscription(
            $endpoint,
            (string) $request->validated('keys.p256dh'),
            (string) $request->validated('keys.auth'),
            $request->validated('content_encoding') ?: 'aes128gcm',
        );

        $request->session()->put(self::SESSION_ENDPOINT, $endpoint);

        return response()->json(['subscribed' => true]);
    }

    public function destroy(DestroyPushSubscriptionRequest $request): JsonResponse
    {
        $endpoint = (string) $request->validated('endpoint');

        $request->user()->deletePushSubscription($endpoint);

        if ($request->session()->get(self::SESSION_ENDPOINT) === $endpoint) {
            $request->session()->forget(self::SESSION_ENDPOINT);
        }

        return response()->json(['subscribed' => false]);
    }

    public function open(Request $request, PushDelivery $delivery, NotificationCenter $center): RedirectResponse
    {
        $user = $request->user();

        abort_unless($delivery->user_id === $user->id, 404);

        if ($delivery->clicked_at === null) {
            $delivery->update(['clicked_at' => now()]);
        }

        if ($delivery->notification_id !== null) {
            $center->markRead($user, $delivery->notification_id);
        }

        if (blank($delivery->url)) {
            return redirect()->route('notifications.index');
        }

        return redirect()->to($this->sameSite((string) $delivery->url));
    }

    /**
     * Bell links are our own; anything else falls back to the bell list.
     */
    private function sameSite(string $url): string
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return $host === parse_url((string) config('app.url'), PHP_URL_HOST) ? $url : route('notifications.index');
    }
}
