<?php

namespace App\Console\Commands\Support;

use App\Models\Pet;
use Illuminate\Console\Command;

class DeletePetMedia extends Command
{
    protected $signature = 'pet:delete-media {pet_id}';

    protected $description = 'Delete all media and associated files for a given pet ID';

    public function handle(): int
    {
        $petId = $this->argument('pet_id');

        /** @var Pet|null $pet */
        $pet = Pet::find($petId);

        if (! $pet) {
            $this->error("Pet with ID {$petId} not found.");

            return self::FAILURE;
        }

        $mediaCount = $pet->media()->count();

        if ($mediaCount === 0) {
            $this->info("No media found for pet ID {$petId}.");

            return self::SUCCESS;
        }

        $this->info("Deleting {$mediaCount} media items...");

        foreach ($pet->media as $media) {
            $media->delete(); // this deletes file and DB record
        }

        $this->info("All media for pet ID {$petId} have been deleted.");

        return self::SUCCESS;
    }
}
