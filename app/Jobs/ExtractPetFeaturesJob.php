<?php

namespace App\Jobs;

use App\Actions\ExtractPetFeatures;
use App\Models\Pet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Extracts one pet's señas particulares in the background, for the bulk
 * command. Only staff queue it; nothing dispatches it on its own.
 */
class ExtractPetFeaturesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /**
     * Sits above the agent's own HTTP timeout so a call still in flight is
     * never cut off by the worker.
     */
    public int $timeout;

    public function __construct(
        public Pet $pet,
        public bool $force = false,
    ) {
        $this->timeout = (int) config('biz.pet_attributes.ai_timeout', 90) + 60;
    }

    public function handle(ExtractPetFeatures $extractor): void
    {
        $pet = $this->pet->fresh();

        if ($pet === null) {
            return;
        }

        $result = $extractor->execute($pet, force: $this->force);

        if ($result['error'] !== null) {
            logger()->warning("ExtractPetFeaturesJob skipped for pet {$pet->getKey()}: {$result['error']}");
        }
    }
}
