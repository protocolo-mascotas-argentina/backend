<?php

namespace App\Models;

use App\Enums\NewsletterAudience;
use App\Enums\NewsletterSubscriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Local, authoritative record of what a person agreed to receive.
 *
 * MailerLite is a downstream copy: this table is what we can show a regulator
 * under Ley 25.326 / GDPR, and what lets us rebuild the lists if the remote
 * account is lost.
 *
 * @property int $id
 * @property int $user_id
 * @property string $email
 * @property NewsletterAudience $audience
 * @property NewsletterSubscriptionStatus $status
 * @property Carbon|null $consented_at
 * @property string|null $consent_ip
 * @property string|null $consent_user_agent
 * @property string|null $consent_source
 * @property string|null $consent_version
 * @property string|null $consent_text
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property string|null $unsubscribe_reason
 * @property string|null $mailerlite_subscriber_id
 * @property Carbon|null $synced_at
 * @property string|null $sync_error
 * @property-read User $user
 */
class NewsletterSubscription extends Model
{
    use HasFactory;

    /** Days a double opt-in confirmation link stays valid. */
    public const CONFIRMATION_TTL_DAYS = 7;

    protected $fillable = [
        'user_id',
        'email',
        'audience',
        'status',
        'consented_at',
        'consent_ip',
        'consent_user_agent',
        'consent_source',
        'consent_version',
        'consent_text',
        'confirmation_sent_at',
        'confirmed_at',
        'unsubscribed_at',
        'unsubscribe_reason',
        'mailerlite_subscriber_id',
        'synced_at',
        'sync_error',
    ];

    protected function casts(): array
    {
        return [
            'audience' => NewsletterAudience::class,
            'status' => NewsletterSubscriptionStatus::class,
            'consented_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', NewsletterSubscriptionStatus::Subscribed->value);
    }

    public function scopeForAudience(Builder $query, NewsletterAudience $audience): Builder
    {
        return $query->where('audience', $audience->value);
    }

    /**
     * A pending record whose confirmation link has not been used yet, so the
     * preference form can offer to resend it.
     */
    public function isAwaitingConfirmation(): bool
    {
        return $this->status === NewsletterSubscriptionStatus::Pending;
    }

    public function isSubscribed(): bool
    {
        return $this->status === NewsletterSubscriptionStatus::Subscribed;
    }

    /**
     * Double opt-in link. Expires so a leaked mailbox cannot be used to confirm
     * a subscription months later.
     */
    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->addDays(self::CONFIRMATION_TTL_DAYS),
            ['subscription' => $this->getKey()]
        );
    }

    /**
     * One-click opt-out, safe to put in every email footer. Never expires:
     * an unsubscribe link that stops working is a compliance problem.
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['subscription' => $this->getKey()]);
    }

    /**
     * Opt out of every audience at once. The `all` flag is inside the signature,
     * so it cannot be appended to a single-audience link by hand.
     */
    public function unsubscribeAllUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['subscription' => $this->getKey(), 'all' => 1]);
    }
}
