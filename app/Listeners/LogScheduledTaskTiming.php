<?php

namespace App\Listeners;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\Log;

/**
 * Registra inicio y fin de cada tarea programada en el canal `schedule`.
 *
 * Sirve para cruzar los cortes que reporta el monitoreo externo contra la
 * tarea que estaba corriendo en ese momento.
 */
class LogScheduledTaskTiming
{
    public function handle(ScheduledTaskStarting|ScheduledTaskFinished|ScheduledTaskSkipped|ScheduledTaskFailed $event): void
    {
        $task = $event->task->getSummaryForDisplay();

        match (true) {
            $event instanceof ScheduledTaskStarting => Log::channel('schedule')->info("start {$task}", [
                'expression' => $event->task->expression,
            ]),
            $event instanceof ScheduledTaskFinished => Log::channel('schedule')->info("end {$task}", [
                'runtime_s' => round($event->runtime, 2),
                'peak_mb' => $this->peakMegabytes(),
            ]),
            $event instanceof ScheduledTaskSkipped => Log::channel('schedule')->info("skipped {$task}"),
            $event instanceof ScheduledTaskFailed => Log::channel('schedule')->error("failed {$task}", [
                'exception' => $event->exception->getMessage(),
                'peak_mb' => $this->peakMegabytes(),
            ]),
        };
    }

    private function peakMegabytes(): float
    {
        return round(memory_get_peak_usage(true) / 1048576, 1);
    }
}
