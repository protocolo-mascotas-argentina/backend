<?php

namespace App\Jobs;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Services\Comparison\FoundPetScanner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Scores one lost or found post against its counterparts right away, instead
 * of waiting for the weekly sweep: on a post going live, and again once the AI
 * has completed a pet's traits.
 */
class ScanComparisonsForPostJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public int $uniqueFor = 600;

    public function __construct(public LostPet|FoundPet $post)
    {
        $this->onQueue('comparisons');
    }

    public function uniqueId(): string
    {
        return $this->post->getMorphClass().':'.$this->post->getKey();
    }

    public function handle(FoundPetScanner $scanner): void
    {
        $post = $this->post->fresh(['location', 'petable.tags']);

        if ($post === null) {
            return;
        }

        $post instanceof LostPet
            ? $scanner->scanLostPet($post)
            : $scanner->scanFoundPet($post);
    }
}
