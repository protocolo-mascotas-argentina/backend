<?php

namespace App\Console\Commands;

use App\Actions\RegeneratePetThumbnails as RegeneratePetThumbnailsAction;
use App\Models\Pet;
use Illuminate\Console\Command;

class RegeneratePetThumbnails extends Command
{
    protected $signature = 'app:regenerate-pet-thumbnails {pet : The Pet ID}';

    protected $description = 'Regenerate thumbnail, optimized and xsmall images for a given pet post';

    public function handle(RegeneratePetThumbnailsAction $regenerator): int
    {
        $pet = Pet::find($this->argument('pet'));

        if (! $pet) {
            $this->error("Pet #{$this->argument('pet')} not found.");

            return self::FAILURE;
        }

        if (! $regenerator->execute($pet)) {
            $this->error("Thumbnail regeneration failed for pet #{$pet->id}.");

            return self::FAILURE;
        }

        $this->info("Thumbnails regenerated for pet #{$pet->id}.");

        return self::SUCCESS;
    }
}
