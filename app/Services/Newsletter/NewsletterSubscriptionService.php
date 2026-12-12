<?php

namespace App\Services\Newsletter;

use App\Enums\NewsletterAudience;
use App\Enums\NewsletterSubscriptionStatus;
use App\Jobs\ForgetNewsletterSubscriberJob;
use App\Jobs\SyncNewsletterSubscriptionJob;
use App\Models\NewsletterSubscription;
use App\Models\User;
use App\Notifications\ConfirmNewsletterSubscription;
use App\Settings\NewsletterSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Owns the consent lifecycle: opt-in, double opt-in confirmation, opt-out and
 * remote suppression. Nothing else in the app should write to
 * {@see NewsletterSubscription} directly.
 */
class NewsletterSubscriptionService
{
    public function __construct(
        private readonly MailerLiteClient $client,
        private readonly NewsletterSettings $settings,
    ) {}

    /**
     * Audiences the user may choose from: allowed for their role and actually
     * mapped to a MailerLite group.
     *
     * @return array<int, NewsletterAudience>
     */
    public function audiencesFor(User $user): array
    {
        return array_values(array_filter(
            NewsletterAudience::availableFor($user),
            fn (NewsletterAudience $audience): bool => $this->settings->isConfiguredFor($audience)
        ));
    }

    /**
     * Existing consent records keyed by audience value, for rendering the form.
     *
     * @return Collection<string, NewsletterSubscription>
     */
    public function preferencesFor(User $user): Collection
    {
        return $user->newsletterSubscriptions()
            ->get()
            ->keyBy(fn (NewsletterSubscription $subscription): string => $subscription->audience->value);
    }

    /**
     * A person who is banned, anonymised or whose address already hard-bounced
     * must never be pushed to the mailing list.
     */
    public function isEligible(User $user): bool
    {
        return blank($user->banned_at)
            && blank($user->anonymized_at)
            && blank($user->email_bounced_at)
            && filled($user->email);
    }

    /**
     * Reconcile the user's stored preferences with the audiences they ticked.
     *
     * @param  array<int, string>  $chosenAudiences
     * @return array{opted_in: array<int, string>, opted_out: array<int, string>}
     */
    public function syncPreferences(User $user, array $chosenAudiences, ConsentContext $context): array
    {
        $existing = $this->preferencesFor($user);
        $optedIn = [];
        $optedOut = [];

        foreach ($this->audiencesFor($user) as $audience) {
            $wanted = in_array($audience->value, $chosenAudiences, true);
            $current = $existing->get($audience->value);

            if ($wanted && ! $this->isOptedIn($current)) {
                $this->optIn($user, $audience, $context);
                $optedIn[] = $audience->value;

                continue;
            }

            if (! $wanted && $this->isOptedIn($current)) {
                $this->optOut($user, $audience, 'user_preference');
                $optedOut[] = $audience->value;
            }
        }

        return ['opted_in' => $optedIn, 'opted_out' => $optedOut];
    }

    /**
     * Record consent and start double opt-in. The subscriber is NOT pushed to
     * MailerLite until the confirmation link is clicked.
     */
    public function optIn(User $user, NewsletterAudience $audience, ConsentContext $context): NewsletterSubscription
    {
        if (! $audience->isAvailableFor($user)) {
            throw new MailerLiteException("El boletín {$audience->value} no está disponible para este usuario.");
        }

        $subscription = NewsletterSubscription::firstOrNew([
            'user_id' => $user->id,
            'audience' => $audience->value,
        ]);

        if ($subscription->exists && $subscription->status->isSuppressed()) {
            Log::info('Newsletter opt-in on a suppressed address; requiring fresh confirmation', [
                'user_id' => $user->id,
                'audience' => $audience->value,
                'status' => $subscription->status->value,
            ]);
        }

        $subscription->fill($context->toAttributes());
        $subscription->email = $user->email;
        $subscription->status = NewsletterSubscriptionStatus::Pending;
        $subscription->confirmed_at = null;
        $subscription->unsubscribed_at = null;
        $subscription->unsubscribe_reason = null;
        $subscription->sync_error = null;
        $subscription->save();

        $this->sendConfirmation($subscription);

        activity()
            ->causedBy($user)
            ->performedOn($subscription)
            ->withProperties(['audience' => $audience->value, 'source' => $context->source])
            ->log('solicitó suscribirse a un boletín');

        return $subscription;
    }

    public function sendConfirmation(NewsletterSubscription $subscription): void
    {
        if (! $this->isEligible($subscription->user)) {
            Log::info('Skipped newsletter confirmation for ineligible user', [
                'user_id' => $subscription->user_id,
            ]);

            return;
        }

        $subscription->user->notify(new ConfirmNewsletterSubscription($subscription));

        $subscription->forceFill(['confirmation_sent_at' => now()])->save();
    }

    /**
     * The double opt-in link was clicked: consent is now provable end to end,
     * so the subscriber may be pushed to MailerLite.
     */
    public function confirm(NewsletterSubscription $subscription): NewsletterSubscription
    {
        if ($subscription->status === NewsletterSubscriptionStatus::Subscribed) {
            return $subscription;
        }

        $subscription->forceFill([
            'status' => NewsletterSubscriptionStatus::Subscribed,
            'confirmed_at' => now(),
            'unsubscribed_at' => null,
            'unsubscribe_reason' => null,
        ])->save();

        activity()
            ->causedBy($subscription->user)
            ->performedOn($subscription)
            ->withProperties(['audience' => $subscription->audience->value])
            ->log('confirmó su suscripción a un boletín');

        SyncNewsletterSubscriptionJob::dispatch($subscription->id);

        return $subscription;
    }

    public function optOut(User $user, NewsletterAudience $audience, string $reason): ?NewsletterSubscription
    {
        $subscription = NewsletterSubscription::query()
            ->where('user_id', $user->id)
            ->forAudience($audience)
            ->first();

        if ($subscription === null) {
            return null;
        }

        $subscription->forceFill([
            'status' => NewsletterSubscriptionStatus::Unsubscribed,
            'unsubscribed_at' => now(),
            'unsubscribe_reason' => $reason,
        ])->save();

        activity()
            ->causedBy($user)
            ->performedOn($subscription)
            ->withProperties(['audience' => $audience->value, 'reason' => $reason])
            ->log('se dio de baja de un boletín');

        SyncNewsletterSubscriptionJob::dispatch($subscription->id);

        return $subscription;
    }

    /**
     * Opt the user out of every audience at once — used by the one-click
     * unsubscribe link and by account deletion.
     *
     * @return array<int, string>
     */
    public function optOutOfEverything(User $user, string $reason): array
    {
        $removed = [];

        foreach ($this->preferencesFor($user) as $subscription) {
            if (! $this->isOptedIn($subscription)) {
                continue;
            }

            $this->optOut($user, $subscription->audience, $reason);
            $removed[] = $subscription->audience->value;
        }

        return $removed;
    }

    /**
     * Account deletion: revoke every audience and erase the address remotely.
     *
     * The erasure job carries the email, not a record id, because deleting the
     * user cascades the consent records away before the queue picks it up.
     */
    public function purgeSubscriber(User $user): void
    {
        $email = $user->email;

        $this->optOutOfEverything($user, 'account_deleted');

        if (filled($email)) {
            ForgetNewsletterSubscriberJob::dispatch($email);
        }
    }

    /**
     * Applied from MailerLite webhooks. Suppression is address-wide: a bounce
     * or spam complaint invalidates every audience for that address.
     */
    public function suppress(string $email, NewsletterSubscriptionStatus $status, string $reason): int
    {
        $subscriptions = NewsletterSubscription::query()
            ->where('email', $email)
            ->whereNotIn('status', [$status->value])
            ->get();

        foreach ($subscriptions as $subscription) {
            $subscription->forceFill([
                'status' => $status,
                'unsubscribed_at' => now(),
                'unsubscribe_reason' => $reason,
            ])->save();
        }

        return $subscriptions->count();
    }

    /**
     * Push one consent record to MailerLite. Called from the queued job so the
     * request cycle never blocks on the remote API.
     */
    public function push(NewsletterSubscription $subscription): void
    {
        if (! $this->settings->enabled || ! $this->client->isConfigured()) {
            return;
        }

        $groupId = $this->settings->groupIdFor($subscription->audience);

        if ($groupId === null) {
            throw new MailerLiteException("El boletín {$subscription->audience->value} no tiene un grupo de MailerLite asignado.");
        }

        $subscription->loadMissing('user');

        if ($subscription->isSubscribed() && $this->isEligible($subscription->user)) {
            $this->pushSubscribed($subscription, $groupId);
        } else {
            $this->pushRemoved($subscription, $groupId);
        }

        $subscription->forceFill(['synced_at' => now(), 'sync_error' => null])->save();
    }

    private function pushSubscribed(NewsletterSubscription $subscription, string $groupId): void
    {
        $user = $subscription->user;

        $data = $this->client->upsertSubscriber($subscription->email, [
            'status' => 'active',
            'resubscribe' => true,
            'groups' => [$groupId],
            'fields' => array_filter([
                'name' => $user->name,
                'last_name' => $user->profile?->lastname,
            ]),
            'ip_address' => $subscription->consent_ip,
            'optin_ip' => $subscription->consent_ip,
            'opted_in_at' => $subscription->confirmed_at?->utc()->format('Y-m-d H:i:s'),
            'subscribed_at' => $subscription->consented_at?->utc()->format('Y-m-d H:i:s'),
        ]);

        if (isset($data['id'])) {
            $subscription->mailerlite_subscriber_id = (string) $data['id'];
        }
    }

    private function pushRemoved(NewsletterSubscription $subscription, string $groupId): void
    {
        $subscriberId = $subscription->mailerlite_subscriber_id
            ?? ($this->client->findSubscriber($subscription->email)['id'] ?? null);

        if ($subscriberId === null) {
            return;
        }

        $subscriberId = (string) $subscriberId;
        $subscription->mailerlite_subscriber_id = $subscriberId;

        $this->client->removeFromGroup($subscriberId, $groupId);

        if ($this->hasAnyActiveSubscription($subscription)) {
            return;
        }

        $this->client->unsubscribe($subscriberId);
    }

    /**
     * True when the address still has consent for some other audience, in which
     * case the remote subscriber must stay active.
     */
    private function hasAnyActiveSubscription(NewsletterSubscription $subscription): bool
    {
        return NewsletterSubscription::query()
            ->where('email', $subscription->email)
            ->whereKeyNot($subscription->getKey())
            ->active()
            ->exists();
    }

    private function isOptedIn(?NewsletterSubscription $subscription): bool
    {
        return $subscription !== null
            && in_array($subscription->status, [
                NewsletterSubscriptionStatus::Pending,
                NewsletterSubscriptionStatus::Subscribed,
            ], true);
    }
}
