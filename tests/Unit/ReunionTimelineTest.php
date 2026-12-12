<?php

namespace Tests\Unit;

use App\Services\Reunions\ReunionTimeline;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReunionTimeline::class)]
class ReunionTimelineTest extends TestCase
{
    public function test_a_lost_pet_timeline_measures_report_delay_and_time_lost(): void
    {
        $timeline = ReunionTimeline::make(
            lostAt: Carbon::parse('2026-03-01 22:00'),
            lostReportedAt: Carbon::parse('2026-03-03 08:00'),
            foundAt: null,
            foundReportedAt: null,
            reunitedAt: Carbon::parse('2026-03-15'),
        );

        $this->assertSame(2, $timeline->reportDelayDays);
        $this->assertSame(14, $timeline->lostForDays);
        $this->assertNull($timeline->fosterDays);
        $this->assertSame(14, $timeline->daysToReunion);
    }

    public function test_a_found_pet_timeline_measures_foster_time(): void
    {
        $timeline = ReunionTimeline::make(
            lostAt: null,
            lostReportedAt: null,
            foundAt: Carbon::parse('2026-03-10'),
            foundReportedAt: Carbon::parse('2026-03-10'),
            reunitedAt: Carbon::parse('2026-03-13'),
        );

        $this->assertSame(0, $timeline->reportDelayDays);
        $this->assertNull($timeline->lostForDays);
        $this->assertSame(3, $timeline->fosterDays);
        $this->assertSame(3, $timeline->daysToReunion);
    }

    public function test_time_lost_counts_from_the_earliest_event(): void
    {
        $timeline = ReunionTimeline::make(
            lostAt: Carbon::parse('2026-03-05'),
            lostReportedAt: Carbon::parse('2026-03-05'),
            foundAt: Carbon::parse('2026-03-02'),
            foundReportedAt: Carbon::parse('2026-03-02'),
            reunitedAt: Carbon::parse('2026-03-12'),
        );

        $this->assertSame(10, $timeline->lostForDays);
        $this->assertSame(10, $timeline->fosterDays);
    }

    public function test_unbelievable_spans_are_dropped(): void
    {
        config(['biz.reunited.wall.max_days' => 730]);

        $negative = ReunionTimeline::make(
            lostAt: Carbon::parse('2026-03-10'),
            lostReportedAt: Carbon::parse('2026-03-01'),
            foundAt: null,
            foundReportedAt: null,
            reunitedAt: Carbon::parse('2026-03-05'),
        );

        $this->assertNull($negative->reportDelayDays);
        $this->assertNull($negative->lostForDays);

        $tooLong = ReunionTimeline::make(
            lostAt: Carbon::parse('2020-01-01'),
            lostReportedAt: Carbon::parse('2020-01-02'),
            foundAt: null,
            foundReportedAt: null,
            reunitedAt: Carbon::parse('2026-01-01'),
        );

        $this->assertSame(1, $tooLong->reportDelayDays);
        $this->assertNull($tooLong->lostForDays);
        $this->assertNull($tooLong->daysToReunion);
    }

    public function test_missing_dates_leave_spans_empty(): void
    {
        $timeline = ReunionTimeline::make(Carbon::parse('2026-03-01'), null, null, null, null);

        $this->assertNull($timeline->reportDelayDays);
        $this->assertNull($timeline->lostForDays);
        $this->assertNull($timeline->daysToReunion);
    }

    public function test_spans_read_like_people_talk(): void
    {
        $this->assertSame('el mismo día', ReunionTimeline::human(0));
        $this->assertSame('1 día', ReunionTimeline::human(1));
        $this->assertSame('9 días', ReunionTimeline::human(9));
        $this->assertSame('3 semanas', ReunionTimeline::human(20));
        $this->assertSame('4 meses', ReunionTimeline::human(120));
    }
}
