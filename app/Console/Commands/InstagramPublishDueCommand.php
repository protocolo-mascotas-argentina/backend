<?php

namespace App\Console\Commands;

use App\Services\Instagram\InstagramAutoQueue;
use App\Services\Instagram\InstagramSchedule;
use Illuminate\Console\Command;

class InstagramPublishDueCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:instagram-publish-due';

    /**
     * @var string
     */
    protected $description = 'Queue ready found/lost cases by themselves, then send the next due case of the Instagram posting queue (at most one per run)';

    public function handle(InstagramSchedule $schedule, InstagramAutoQueue $autoQueue): int
    {
        foreach ($autoQueue->run() as $queued) {
            $this->line("{$queued->pet->reference()}: queued by itself for {$queued->scheduled_for?->format('d/m H:i')}");
        }

        $record = $schedule->tick();

        if ($record === null) {
            $this->line($schedule->isRunning() ? 'Nothing due.' : 'The Instagram queue is off or paused.');

            return self::SUCCESS;
        }

        $this->info("{$record->pet->reference()}: {$record->status->label()}".($record->error ? " ({$record->error})" : ''));

        return self::SUCCESS;
    }
}
