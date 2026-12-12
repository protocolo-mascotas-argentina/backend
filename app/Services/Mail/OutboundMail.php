<?php

namespace App\Services\Mail;

use App\Jobs\SendThrottledMailJob;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * The single door every application email goes through, so the global send
 * budget sees all of it. Call this instead of the Mail facade.
 */
class OutboundMail
{
    /**
     * Rate limiter name registered in AppServiceProvider.
     */
    public const LIMITER = 'outbound-mail';

    /**
     * The two limits need distinct keys: RateLimited hashes the limiter name
     * together with the limit key, so sharing one key would collapse both
     * limits onto a single counter.
     */
    public const HOURLY_KEY = 'outbound-mail:hour';

    public const MINUTE_KEY = 'outbound-mail:minute';

    /**
     * @param  string|array<int, string>|null  $to  Recipient, or null when the mailable addresses itself.
     */
    public static function send(Mailable $mailable, string|array|null $to = null): void
    {
        static::dispatch($mailable, $to, (string) config('biz.email.queue'));
    }

    /**
     * Mail the recipient is waiting on right now, such as a verification link.
     * It still counts against the budget, but its queue is worked ahead of the
     * bulk one so it never sits behind a backlog of reminders.
     *
     * @param  string|array<int, string>|null  $to  Recipient, or null when the mailable addresses itself.
     */
    public static function sendPriority(Mailable $mailable, string|array|null $to = null): void
    {
        static::dispatch($mailable, $to, (string) config('biz.email.priority_queue'));
    }

    /**
     * The cache key RateLimited counts against for one of the limit keys above.
     */
    public static function counterFor(string $limitKey): string
    {
        return md5(self::LIMITER.$limitKey);
    }

    /**
     * @param  string|array<int, string>|null  $to
     */
    protected static function dispatch(Mailable $mailable, string|array|null $to, string $queue): void
    {
        if (static::queueingIsDisabled()) {
            static::sendNow($mailable, $to);

            return;
        }

        SendThrottledMailJob::dispatch($mailable, $to)
            ->onConnection((string) config('biz.email.connection'))
            ->onQueue($queue);
    }

    /**
     * On the sync driver a released job never runs again, so a throttled send
     * would silently disappear. Send straight through instead.
     */
    protected static function queueingIsDisabled(): bool
    {
        return config('queue.default') === 'sync';
    }

    /**
     * @param  string|array<int, string>|null  $to
     */
    protected static function sendNow(Mailable $mailable, string|array|null $to): void
    {
        if ($to === null) {
            Mail::send($mailable);

            return;
        }

        Mail::to($to)->send($mailable);
    }
}
