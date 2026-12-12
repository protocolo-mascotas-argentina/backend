<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The Instagram posting queue: the times of day a scheduled case goes out,
 * how many per day, the minimum gap between two posts and the switches that
 * stop it (staff pause, or the queue pausing itself after failures).
 */
class InstagramScheduleSettings extends Settings
{
    /**
     * Off at deploy: cases can be scheduled, nothing goes out until it is on.
     */
    public bool $enabled;

    /**
     * Paused by staff or by the queue itself after failures in a row.
     */
    public bool $paused;

    public ?string $pauseReason;

    /**
     * Posting times, "HH:MM" in Argentina's time, that new cases fill in order.
     *
     * @var list<string>
     */
    public array $slots;

    /**
     * Scheduled posts per day; manual posts never wait for it.
     */
    public int $dailyCap;

    /**
     * Minutes after any post (manual included) before a scheduled one goes out.
     */
    public int $minGapMinutes;

    /**
     * Found cases queue themselves once ready, {@see $foundDelayMinutes}
     * after they were published, ahead of the rest.
     */
    public bool $autoQueueFound;

    /**
     * Lost cases queue themselves at the end of the queue once ready and
     * after their first velita or apoyo solidario.
     */
    public bool $autoQueueLost;

    public int $foundDelayMinutes;

    /**
     * Found cases queued by themselves per day; they never take the
     * {@see $dailyCap} of the regular posting times.
     */
    public int $foundDailyCap;

    public static function group(): string
    {
        return 'instagram_schedule';
    }
}
