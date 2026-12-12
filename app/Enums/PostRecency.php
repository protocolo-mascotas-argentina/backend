<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Calendar bucket of how recent a post's event is, shown as a badge on the
 * wall. Anything before the current month, or in the future, has no bucket.
 */
enum PostRecency: string
{
    case Today = 'today';
    case Yesterday = 'yesterday';
    case ThisWeek = 'this_week';
    case ThisMonth = 'this_month';

    public static function fromDate(?CarbonInterface $date, ?CarbonInterface $now = null): ?self
    {
        if ($date === null) {
            return null;
        }

        $now ??= now();
        $date = $date->copy()->setTimezone($now->getTimezone());

        return match (true) {
            $date->greaterThan($now->copy()->endOfDay()) => null,
            $date->isSameDay($now) => self::Today,
            $date->isSameDay($now->copy()->subDay()) => self::Yesterday,
            $date->greaterThanOrEqualTo($now->copy()->startOfWeek(CarbonInterface::MONDAY)) => self::ThisWeek,
            $date->greaterThanOrEqualTo($now->copy()->startOfMonth()) => self::ThisMonth,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Hoy',
            self::Yesterday => 'Ayer',
            self::ThisWeek => 'Esta semana',
            self::ThisMonth => 'Este mes',
        };
    }
}
