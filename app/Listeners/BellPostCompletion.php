<?php

namespace App\Listeners;

use App\Events\PetBroadcastReady;
use App\Services\QuickPost\PostCompletionReminders;

/**
 * As soon as a quick post is processed, tells the family what would make it
 * better, through the bell.
 */
class BellPostCompletion
{
    public function __construct(private PostCompletionReminders $reminders) {}

    public function handle(PetBroadcastReady $event): void
    {
        $this->reminders->bell($event->post);
    }
}
