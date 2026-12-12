<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The offline phone app (mm-mobile). Its families can send a lost or found
 * case to the site, published once they confirm their e-mail with a code,
 * send the pets they saw as quick sightings, and the site may carry their
 * knocks between phones.
 */
class MobileAppSettings extends Settings
{
    /**
     * Off at deploy. Off, the app hides "publicar en misionmascota.org" and the
     * site refuses new cases from it; pending codes and closes keep working.
     */
    public bool $acceptSubmissions;

    /**
     * Off at deploy. On, the site carries the app's knocks (sealed messages
     * between a finder and an owner) for phones that turned the relay on in
     * Ajustes. Off, it refuses new ones; those already held can still be fetched.
     */
    public bool $relayKnocks;

    /**
     * On at deploy. On, seen cases the phones send (their owners can turn it
     * off in Ajustes) arrive as quick sightings for staff to review. Off, the
     * site refuses new ones and the app stops sending them.
     */
    public bool $acceptSightings;

    /**
     * On at deploy. On, sightings from the app arrive visible to staff only and
     * wait for a moderator to approve them (then logged-in users see them, as
     * before) or reject them. Off, they arrive visible to logged-in users.
     */
    public bool $reviewSightings;

    /**
     * Hours a pending app sighting waits before it is approved by itself, so a
     * weekend backlog doesn't hide fresh sightings from families. 0: never.
     */
    public int $sightingReviewHours;

    /**
     * On at deploy. On, phones can report a case they received (inappropriate,
     * spam, scam) for staff to review, who may remove it from every phone.
     * Off, the site refuses new reports; removals already issued keep reaching phones.
     */
    public bool $acceptReports;

    /**
     * Off at deploy. On, phones send the carry receipts they hold (two phones
     * co-signed that a case with a post here passed between them) and the
     * meeting receipts that let a carrier count. Off, the site refuses them
     * and the app stops sending. Lighting is VelitaSettings::networkEnabled.
     */
    public bool $acceptCarries;

    /**
     * Off at deploy. On, any account can link the phone app from Mi cuenta →
     * App del teléfono: its sightings skip the review window when the account
     * qualifies (AppSightingTrust), and staff get the app's Revisión screen.
     * Off, the page and the link endpoints refuse; links kept stay.
     */
    public bool $accountLink;

    /**
     * Off at deploy. On, phones send one usage report a day (mm-mobile
     * docs/stats.md): a random stats ID, never the phone key; counters; a
     * province and geohash-4 cell; hashed case IDs. Off, the site refuses them
     * and the app keeps them queued (30 days). The privacy policy must mention
     * them before this goes on.
     */
    public bool $acceptStats;

    /** This year's salt for hashed case IDs, base64url of 32 bytes. Rotated every January 1 (RotateAppStatsSalt). */
    public string $statsSalt;

    /** Its name, the year it was made for: the app echoes it with each batch. */
    public string $statsSaltId;

    /** Last year's name, still taken in January for backlogs closed before the change. '' when none. */
    public string $statsPreviousSaltId;

    public static function group(): string
    {
        return 'mobile_app';
    }
}
