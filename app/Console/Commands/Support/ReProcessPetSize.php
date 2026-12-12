<?php

namespace App\Console\Commands\Support;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\FormType;
use Illuminate\Console\Command;

class ReProcessPetSize extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-pet-size';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess pet size';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $formSubmissions = FormSubmission::all();

        foreach ($formSubmissions as $formSubmission) {
            $this->info("Process FORM TOKEN={$formSubmission->event_id}");
            $size = $formSubmission->fromPayload('pet_size');
            if ($formSubmission->type === FormType::LOST_DOG->value) {
                $lostPet = LostPet::where('token', $formSubmission->event_id)->first();
                if ($lostPet instanceof LostPet) {
                    $pet = $lostPet->petable;
                    if ($pet instanceof Pet) {

                        if (! is_null($pet->size)) {
                            $this->info("Already Updated LOST PET_ID={$pet->id}");

                            continue;
                        }

                        $this->setPetSize($pet, $formSubmission);
                        $pet->save();

                        $this->info("Updated LOST PET_ID={$pet->id} (SIZE={$size})");
                    }
                }
            }

            if ($formSubmission->type === FormType::FOUND_DOG->value) {
                $foundPet = FoundPet::where('token', $formSubmission->event_id)->first();
                if ($foundPet instanceof FoundPet) {
                    $pet = $foundPet->petable;
                    if ($pet instanceof Pet) {

                        if (! is_null($pet->size)) {
                            $this->info("Already Updated LOST PET_ID={$pet->id}");

                            continue;
                        }

                        $this->setPetSize($pet, $formSubmission);
                        $pet->save();

                        $this->info("Updated FOUND PET_ID={$pet->id} ($size)");
                    }
                }
            }
        }

        $this->info('Done');
    }

    private function setPetSize(Pet $pet, FormSubmission $formSubmission): void
    {
        $size = $formSubmission->fromPayload('pet_size');

        $pet->size = $size;
    }
}
