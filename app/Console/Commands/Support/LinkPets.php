<?php

namespace App\Console\Commands\Support;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use Illuminate\Console\Command;

class LinkPets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:link-pets';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Links orphan pets with lost/found reports';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $lostPets = LostPet::whereNull('petable_id')->get();

        foreach ($lostPets as $lostPet) {

            $pet = Pet::where('name', $lostPet->pet_name)
                ->where('gender', $lostPet->gender)
                ->get();

            if (count($pet) === 1) {
                $lostPet->petable()->associate($pet->first());
                $lostPet->save();
                $this->info("Linked {$lostPet->token}");
            }

            if (count($pet) === 0) {
                $this->error("No PET records for {$lostPet->token}");
            }

            if (count($pet) > 1) {
                $this->error("Multiple PET records for {$lostPet->token}");
            }
        }

        $foundPets = FoundPet::whereNull('petable_id')->get();

        foreach ($foundPets as $foundPet) {

            $pet = Pet::where('name', $foundPet->pet_name)
                ->where('gender', $foundPet->gender)
                ->get();

            if (count($pet) === 1) {
                $foundPet->petable()->associate($pet->first());
                $foundPet->save();
                $this->info("Linked {$foundPet->token}");
            }

            if (count($pet) === 0) {
                $this->error("No PET records for {$foundPet->token}");
            }

            if (count($pet) > 1) {
                $this->error("Multiple PET records for {$foundPet->token}");
            }
        }
    }
}
