<?php

namespace App\Jobs;

use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Comparison\SightingScanner;
use App\Services\QuickSighting\SightingFollowup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Scores one lost or seen post against its counterparts right away, instead of
 * waiting for the periodic scanner: on a new sighting, on a lost post going
 * live, and again once the AI has completed a pet's traits.
 */
class ScanSightingsForPostJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public int $uniqueFor = 600;

    public function __construct(public LostPet|SeenPet $post)
    {
        $this->onQueue('sightseeings');
    }

    public function uniqueId(): string
    {
        return $this->post->getMorphClass().':'.$this->post->getKey();
    }

    public function handle(SightingScanner $scanner, SightingFollowup $followup): void
    {
        $post = $this->post->fresh(['location', 'petable.tags']);

        if ($post === null) {
            return;
        }

        if ($post instanceof LostPet) {
            $scanner->scanLostPet($post);

            return;
        }

        $scanner->scanSeenPet($post);
        $followup->markScanned($post);
    }
}
