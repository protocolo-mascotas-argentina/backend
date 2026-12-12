<?php

namespace Tests\Feature;

use App\Console\Kernel;
use App\Listeners\LogScheduledTaskTiming;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

#[CoversClass(LogScheduledTaskTiming::class)]
#[CoversClass(Kernel::class)]
class ScheduleTimingLogTest extends TestCase
{
    public function test_scheduled_task_events_are_wired_to_the_timing_listener(): void
    {
        Event::fake();

        Event::assertListening(ScheduledTaskStarting::class, LogScheduledTaskTiming::class);
        Event::assertListening(ScheduledTaskFinished::class, LogScheduledTaskTiming::class);
    }

    public function test_it_logs_the_runtime_of_a_finished_task_to_the_schedule_channel(): void
    {
        $logged = [];

        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('info')->willReturnCallback(function (string $message, array $context) use (&$logged): void {
            $logged[] = [$message, $context];
        });

        Log::shouldReceive('channel')->with('schedule')->andReturn($logger);

        $task = app(Schedule::class)->command('inspire');

        (new LogScheduledTaskTiming)->handle(new ScheduledTaskFinished($task, 12.3456));

        $this->assertCount(1, $logged);
        $this->assertStringStartsWith('end ', $logged[0][0]);
        $this->assertSame(12.35, $logged[0][1]['runtime_s']);
        $this->assertArrayHasKey('peak_mb', $logged[0][1]);
    }

    public function test_the_sitemap_crawl_no_longer_runs_on_the_midnight_boundary(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains($event->command ?? '', 'sitemap:generate'));

        $this->assertCount(1, $events, 'Expected exactly one scheduled sitemap:generate task.');
        $this->assertSame('20 3 * * *', $events->first()->expression);
    }

    public function test_no_other_task_shares_the_new_sitemap_slot(): void
    {
        $collisions = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => $event->expression === '20 3 * * *');

        $this->assertCount(1, $collisions);
    }
}
