<?php

namespace App\Settings;

use App\Services\QuickPost\UnverifiedPosts;
use Spatie\LaravelSettings\Settings;

/**
 * The quick lost/found form: photos, place, story and phone, published in a
 * minute and completed afterwards. Staff can always try it; the switch sends
 * every "publicar" button to it instead of the step-by-step wizard.
 */
class QuickPostSettings extends Settings
{
    /**
     * Off at deploy; staff switch it on once the funnel has a baseline.
     */
    public bool $enabled;

    /**
     * Quick posts one account may send per day, lost and found together.
     */
    public int $dailyLimit;

    /**
     * A family publishes before confirming their e-mail: the post is live and
     * matched at once, waits {@see UnverifiedPosts::HIDE_HOURS}
     * for the confirmation and stays off Instagram and Telegram until then.
     * Off, publishing waits for the confirmation as it used to.
     */
    public bool $publishBeforeVerify;

    public static function group(): string
    {
        return 'quick_post';
    }
}
