<?php

namespace App\Console\Commands\Background;

use App\Services\QuickPost\PostCompletionReminders;
use Illuminate\Console\Command;

/**
 * Emails the holders of quick posts that still lack details: two hours after
 * publishing, and a day after when size or colour are still missing. Runs
 * every fifteen minutes.
 */
class RemindPostCompletion extends Command
{
    protected $signature = 'app:remind-post-completion';

    protected $description = 'Email holders of quick posts that still lack size, colour or other details';

    public function handle(PostCompletionReminders $reminders): int
    {
        $sent = $reminders->sendDue();

        $this->info("Recordatorios: {$sent['first']}. Últimos avisos: {$sent['last_call']}.");

        return self::SUCCESS;
    }
}
