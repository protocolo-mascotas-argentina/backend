<?php

namespace App\Settings;

use App\Enums\NewsletterAudience;
use Spatie\LaravelSettings\Settings;

class NewsletterSettings extends Settings
{
    /**
     * Master kill switch. When false, nothing is pushed to MailerLite and the
     * preference form is hidden — local consent records stay untouched.
     */
    public bool $enabled;

    /** MailerLite group id for {@see NewsletterAudience::Family}. */
    public ?string $familyGroupId;

    /** MailerLite group id for {@see NewsletterAudience::Transit}. */
    public ?string $transitGroupId;

    /** MailerLite group id for {@see NewsletterAudience::Moderator}. */
    public ?string $moderatorGroupId;

    public static function group(): string
    {
        return 'newsletter';
    }

    /**
     * Resolve the configured group id for an audience, or null when the admin
     * has not mapped it yet.
     */
    public function groupIdFor(NewsletterAudience $audience): ?string
    {
        $value = $this->{$audience->settingProperty()};

        return filled($value) ? (string) $value : null;
    }

    /**
     * An audience with no group mapped cannot be offered: consent would have
     * nowhere to land.
     */
    public function isConfiguredFor(NewsletterAudience $audience): bool
    {
        return $this->enabled && $this->groupIdFor($audience) !== null;
    }
}
