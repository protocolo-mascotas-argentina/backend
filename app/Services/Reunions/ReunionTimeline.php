<?php

namespace App\Services\Reunions;

use Carbon\CarbonInterface;

/**
 * The timings of one reunion, in whole days. Every span is null when a date is
 * missing or the result is not believable (negative, or beyond the configured
 * cap), so a typo never reaches the wall or skews the stats.
 */
final readonly class ReunionTimeline
{
    public function __construct(
        public ?int $reportDelayDays,
        public ?int $lostForDays,
        public ?int $fosterDays,
        public ?int $daysToReunion,
    ) {}

    /**
     * @param  CarbonInterface|null  $lostAt  When the family lost the pet (lost post).
     * @param  CarbonInterface|null  $lostReportedAt  When the family published it.
     * @param  CarbonInterface|null  $foundAt  When a finder took the pet in (found post).
     * @param  CarbonInterface|null  $foundReportedAt  When the finder published it.
     */
    public static function make(
        ?CarbonInterface $lostAt,
        ?CarbonInterface $lostReportedAt,
        ?CarbonInterface $foundAt,
        ?CarbonInterface $foundReportedAt,
        ?CarbonInterface $reunitedAt,
    ): self {
        $eventAt = collect([$lostAt, $foundAt])->filter()->sort()->first();

        $reportDelay = $lostAt !== null
            ? self::span($lostAt, $lostReportedAt)
            : self::span($foundAt, $foundReportedAt);

        return new self(
            reportDelayDays: $reportDelay,
            lostForDays: $lostAt !== null ? self::span($eventAt, $reunitedAt) : null,
            fosterDays: self::span($foundAt, $reunitedAt),
            daysToReunion: self::span($eventAt, $reunitedAt),
        );
    }

    /**
     * "el mismo día", "3 días", "2 semanas", "4 meses".
     */
    public static function human(int $days): string
    {
        return match (true) {
            $days === 0 => 'el mismo día',
            $days === 1 => '1 día',
            $days < 14 => "{$days} días",
            $days < 60 => ((int) round($days / 7)).' semanas',
            default => ((int) round($days / 30)).' meses',
        };
    }

    private static function span(?CarbonInterface $from, ?CarbonInterface $to): ?int
    {
        if ($from === null || $to === null) {
            return null;
        }

        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay(), false);

        if ($days < 0 || $days > (int) config('biz.reunited.wall.max_days')) {
            return null;
        }

        return $days;
    }
}
