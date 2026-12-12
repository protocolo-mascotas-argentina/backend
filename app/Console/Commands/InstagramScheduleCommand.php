<?php

namespace App\Console\Commands;

use App\Services\Instagram\InstagramSchedule;
use Illuminate\Console\Command;

class InstagramScheduleCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:instagram-schedule
                            {references* : Case references in posting order, e.g. "MMN 12" "MMN 40"}
                            {--force : Also queue cases already published or closed}
                            {--dry-run : Only show what would be queued}';

    /**
     * @var string
     */
    protected $description = 'Add cases to the Instagram posting queue, each at the next free posting time';

    public function handle(InstagramSchedule $schedule): int
    {
        $references = $schedule->parseReferences((array) $this->argument('references'));
        $review = $schedule->review($references);

        $this->table(['Case', 'State', 'Notes'], array_map(fn (array $row): array => [$row['reference'], $row['state'], implode(' ', $row['notes'])], $review));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $queueable = array_values(array_map(
            fn (array $row): string => $row['reference'],
            array_filter($review, fn (array $row): bool => $row['state'] === 'ok' || ($row['state'] === 'warning' && $this->option('force'))),
        ));

        $result = $schedule->addMany($queueable, null, $this->option('force') ? $queueable : []);

        foreach ($result['scheduled'] as $record) {
            $this->info("{$record->pet->reference()} → {$record->scheduled_for?->format('d/m/Y H:i')}");
        }

        foreach ($result['errors'] as $reference => $error) {
            $this->error("{$reference}: {$error}");
        }

        return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
