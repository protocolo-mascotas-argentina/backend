<?php

namespace App\Listeners;

use App\Events\FoundPostActivated;
use App\Events\LostPostActivated;
use App\Jobs\ScanComparisonsForPostJob;

/**
 * A lost or found post going live is crossed against its counterparts at once;
 * the weekly sweep is only a safety net. Repeated activations collapse into one
 * scan through the job's uniqueness.
 */
class ScanComparisonsOnPostActivated
{
    public function handle(LostPostActivated|FoundPostActivated $event): void
    {
        ScanComparisonsForPostJob::dispatch($event->post);
    }
}
