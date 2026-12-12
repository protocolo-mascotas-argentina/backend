<?php

namespace Tests\Unit\Enums;

use App\Enums\PostRecency;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PostRecency::class)]
class PostRecencyTest extends TestCase
{
    /**
     * Friday, so "this week" reaches back to Monday the 9th.
     */
    private const NOW = '2026-11-13 15:00:00';

    /**
     * @return array<string, array{string, ?PostRecency}>
     */
    public static function datesProvider(): array
    {
        return [
            'earlier today' => ['2026-11-13 00:00:00', PostRecency::Today],
            'later today' => ['2026-11-13 23:59:59', PostRecency::Today],
            'yesterday' => ['2026-11-12 08:00:00', PostRecency::Yesterday],
            'monday of this week' => ['2026-11-09 00:00:00', PostRecency::ThisWeek],
            'sunday of last week' => ['2026-11-08 23:59:59', PostRecency::ThisMonth],
            'first of the month' => ['2026-11-01 00:00:00', PostRecency::ThisMonth],
            'last month' => ['2026-10-31 23:59:59', null],
            'tomorrow' => ['2026-11-14 00:00:00', null],
        ];
    }

    #[DataProvider('datesProvider')]
    public function test_it_buckets_dates_by_calendar(string $date, ?PostRecency $expected): void
    {
        $now = CarbonImmutable::parse(self::NOW);

        $this->assertSame($expected, PostRecency::fromDate(CarbonImmutable::parse($date), $now));
    }

    public function test_a_missing_date_has_no_bucket(): void
    {
        $this->assertNull(PostRecency::fromDate(null, CarbonImmutable::parse(self::NOW)));
    }

    public function test_yesterday_wins_over_last_week_on_a_monday(): void
    {
        $monday = CarbonImmutable::parse('2026-11-16 09:00:00');

        $this->assertSame(PostRecency::Yesterday, PostRecency::fromDate($monday->subDay(), $monday));
    }

    public function test_yesterday_wins_over_last_month_on_the_first(): void
    {
        $first = CarbonImmutable::parse('2026-12-01 09:00:00');

        $this->assertSame(PostRecency::Yesterday, PostRecency::fromDate($first->subDay(), $first));
    }

    public function test_labels(): void
    {
        $this->assertSame('Hoy', PostRecency::Today->label());
        $this->assertSame('Ayer', PostRecency::Yesterday->label());
        $this->assertSame('Esta semana', PostRecency::ThisWeek->label());
        $this->assertSame('Este mes', PostRecency::ThisMonth->label());
    }
}
