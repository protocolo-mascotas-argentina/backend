<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNewsletterPreferencesRequest;
use App\Models\NewsletterSubscription;
use App\Services\Newsletter\ConsentContext;
use App\Services\Newsletter\NewsletterSubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NewsletterPreferencesController extends Controller
{
    public function __construct(private readonly NewsletterSubscriptionService $subscriptions) {}

    /**
     * Save the audiences the user ticked. Every newly ticked audience starts a
     * double opt-in; nothing reaches MailerLite until it is confirmed.
     */
    public function update(UpdateNewsletterPreferencesRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $this->subscriptions->isEligible($user)) {
            return back()->with('error', 'No podemos gestionar boletines para esta cuenta.');
        }

        $result = $this->subscriptions->syncPreferences(
            $user,
            $request->chosenAudiences(),
            ConsentContext::fromRequest($request, 'profile_preferences'),
        );

        return back()->with('success', $this->summarize($result));
    }

    /**
     * Double opt-in landing page. The signed link proves control of the inbox.
     */
    public function confirm(NewsletterSubscription $subscription): View
    {
        $this->subscriptions->confirm($subscription);

        return view('newsletter.confirmed', [
            'subscription' => $subscription->fresh(),
        ]);
    }

    /**
     * One-click opt-out from an email footer. Works signed-out on purpose.
     */
    public function unsubscribe(Request $request, NewsletterSubscription $subscription): View
    {
        if ($request->boolean('all')) {
            $this->subscriptions->optOutOfEverything($subscription->user, 'email_link');
        } else {
            $this->subscriptions->optOut($subscription->user, $subscription->audience, 'email_link');
        }

        return view('newsletter.unsubscribed', [
            'subscription' => $subscription->fresh(),
            'all' => $request->boolean('all'),
            'isCurrentUser' => Auth::id() === $subscription->user_id,
        ]);
    }

    /**
     * @param  array{opted_in: array<int, string>, opted_out: array<int, string>}  $result
     */
    private function summarize(array $result): string
    {
        $messages = [];

        if ($result['opted_in'] !== []) {
            $messages[] = 'Te enviamos un correo para confirmar '
                .(count($result['opted_in']) === 1 ? 'tu suscripción.' : 'tus suscripciones.');
        }

        if ($result['opted_out'] !== []) {
            $messages[] = 'Diste de baja '
                .count($result['opted_out'])
                .(count($result['opted_out']) === 1 ? ' boletín.' : ' boletines.');
        }

        return $messages === [] ? 'No hubo cambios en tus boletines.' : implode(' ', $messages);
    }
}
