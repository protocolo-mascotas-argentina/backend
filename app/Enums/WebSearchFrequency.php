<?php

namespace App\Enums;

/**
 * How often a pet post should be re-searched on the public web. The scheduler
 * runs hourly and only dispatches a post whose last run is older than the
 * interval implied here.
 */
enum WebSearchFrequency: string
{
    case Hourly = 'hourly';
    case SixHourly = '6h';
    case Daily = 'daily';
    case ThreeDaily = '3d';
    case Weekly = 'weekly';

    public function intervalHours(): int
    {
        return match ($this) {
            self::Hourly => 1,
            self::SixHourly => 6,
            self::Daily => 24,
            self::ThreeDaily => 72,
            self::Weekly => 168,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Hourly => 'Cada hora',
            self::SixHourly => 'Cada 6 horas',
            self::Daily => 'Diaria',
            self::ThreeDaily => 'Cada 3 días',
            self::Weekly => 'Semanal',
        };
    }

    /**
     * @return array<string, string> value => label, for admin selectors.
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
