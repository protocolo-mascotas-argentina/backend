<?php

namespace App\Enums;

/**
 * Local lifecycle of a consent record. Deliberately narrower than MailerLite's
 * own status set: this is our proof of what the person agreed to, and when.
 */
enum NewsletterSubscriptionStatus: string
{
    case Pending = 'pending';
    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';
    case Bounced = 'bounced';
    case Complained = 'complained';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de confirmación',
            self::Subscribed => 'Suscripto',
            self::Unsubscribed => 'Dado de baja',
            self::Bounced => 'Rebotado',
            self::Complained => 'Reportado como spam',
        };
    }

    /**
     * Whether the person may be pushed to MailerLite as an active subscriber.
     */
    public function isActive(): bool
    {
        return $this === self::Subscribed;
    }

    /**
     * Terminal states we must never resurrect without a fresh, explicit opt-in.
     */
    public function isSuppressed(): bool
    {
        return in_array($this, [self::Bounced, self::Complained], true);
    }
}
