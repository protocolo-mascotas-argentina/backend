<?php

namespace App\Services\Forms;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;

/**
 * Measures how long a family spent on a form.
 *
 * The clock is kept in the session, keyed by the event id that the form page
 * minted: the browser never sees it, so a fill time cannot be forged, and a
 * submission that arrives without a matching session entry simply carries no
 * timing instead of a made-up one.
 */
class FormTimingService
{
    private const SESSION_KEY = 'form_timings';

    /**
     * How many open forms are remembered per session. A family filling more
     * than a handful of forms at once is not a case worth carrying state for.
     */
    private const MAX_TRACKED = 10;

    /**
     * Steps the wizard reports on. Anything else the browser sends is dropped.
     *
     * @var array<int, string>
     */
    public const KNOWN_STEPS = ['instrucciones', 'mascota', 'lugar', 'contacto', 'fotos', 'revisar'];

    /**
     * Start the clock for a form that is about to be shown.
     */
    public function start(string $eventId): void
    {
        $timings = $this->stored();
        $timings[$eventId] = Carbon::now()->toIso8601String();

        Session::put(self::SESSION_KEY, array_slice($timings, -self::MAX_TRACKED, null, true));
    }

    /**
     * The timing columns for a submission that just landed, ready to be merged
     * into the values of the `FormSubmission` write.
     *
     * @return array{form_started_at: Carbon|null, fill_seconds: int|null, step_seconds: array<string, int>|null}
     */
    public function attributesFor(string $eventId, mixed $stepTimings = null): array
    {
        $startedAt = $this->startedAt($eventId);

        return [
            'form_started_at' => $startedAt,
            'fill_seconds' => $this->fillSeconds($startedAt),
            'step_seconds' => $this->parseStepTimings($stepTimings),
        ];
    }

    /**
     * Whether this session served the form behind the event id, which is how
     * a report about that form is told apart from one about somebody else's.
     */
    public function isOpen(string $eventId): bool
    {
        return array_key_exists($eventId, $this->stored());
    }

    /**
     * Drop the clock of a form that will not be submitted again.
     */
    public function forget(string $eventId): void
    {
        $timings = $this->stored();
        unset($timings[$eventId]);

        Session::put(self::SESSION_KEY, $timings);
    }

    private function startedAt(string $eventId): ?Carbon
    {
        $value = $this->stored()[$eventId] ?? null;

        if (! is_string($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * A negative reading means the clocks disagree and a huge one means the tab
     * sat open; neither is a fill time, so both are dropped.
     */
    private function fillSeconds(?Carbon $startedAt): ?int
    {
        if ($startedAt === null) {
            return null;
        }

        $seconds = (int) $startedAt->diffInSeconds(Carbon::now(), false);

        if ($seconds < 0 || $seconds > $this->maxSeconds()) {
            return null;
        }

        return $seconds;
    }

    /**
     * Per-step seconds measured by the wizard in the browser. It is the only
     * source for them, so it is treated as untrusted input: unknown steps,
     * non-numeric values and impossible durations are discarded.
     *
     * @return array<string, int>|null
     */
    private function parseStepTimings(mixed $stepTimings): ?array
    {
        if (is_string($stepTimings)) {
            $stepTimings = json_decode($stepTimings, true);
        }

        if (! is_array($stepTimings)) {
            return null;
        }

        $parsed = [];

        foreach ($stepTimings as $step => $seconds) {
            if (! in_array($step, self::KNOWN_STEPS, true) || ! is_numeric($seconds)) {
                continue;
            }

            $seconds = (int) $seconds;

            if ($seconds < 0 || $seconds > $this->maxSeconds()) {
                continue;
            }

            $parsed[$step] = $seconds;
        }

        return $parsed === [] ? null : $parsed;
    }

    private function maxSeconds(): int
    {
        return (int) config('biz.form_timing.max_seconds', 7200);
    }

    /**
     * @return array<string, string>
     */
    private function stored(): array
    {
        $timings = Session::get(self::SESSION_KEY, []);

        return is_array($timings) ? $timings : [];
    }
}
