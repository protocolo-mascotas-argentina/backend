<?php

namespace App\Listeners;

use App\Events\LostPostActivated;
use App\Jobs\ScanSightingsForPostJob;

/**
 * A lost post going live is crossed against recent sightings at once, so an
 * animal seen an hour ago does not wait for the periodic scanner. Repeated
 * activations collapse into one scan through the job's uniqueness.
 */
class ScanSightingsOnLostPostActivated
{
    public function handle(LostPostActivated $event): void
    {
        ScanSightingsForPostJob::dispatch($event->post);
    }
}
