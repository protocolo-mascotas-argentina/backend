<?php

namespace App\Console\Commands\Support;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\FormType;
use Illuminate\Console\Command;

class ReProcessPetColors extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-pet-colors';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess pet colors';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $formSubmissions = FormSubmission::all();

        foreach ($formSubmissions as $formSubmission) {
            $this->info("Process FORM TOKEN={$formSubmission->event_id}");
            $colors = $formSubmission->fromPayload('pet_colors');
            if ($formSubmission->type === FormType::LOST_DOG->value) {
                $lostPet = LostPet::where('token', $formSubmission->event_id)->first();
                if ($lostPet instanceof LostPet) {
                    $pet = $lostPet->petable;
                    if ($pet instanceof Pet) {

                        // if(!is_null($pet->coat_color_1)) {
                        //     $this->info("Already Updated LOST PET_ID={$pet->id}");
                        //     continue;
                        // }

                        $this->setPetColors($pet, $formSubmission);
                        $pet->save();

                        $this->info("Updated LOST PET_ID={$pet->id} ($colors)");
                    }
                }
            }

            if ($formSubmission->type === FormType::FOUND_DOG->value) {
                $foundPet = FoundPet::where('token', $formSubmission->event_id)->first();
                if ($foundPet instanceof FoundPet) {
                    $pet = $foundPet->petable;
                    if ($pet instanceof Pet) {

                        // if(!is_null($pet->coat_color_1)) {
                        //     $this->info("Already Updated LOST PET_ID={$pet->id}");
                        //     continue;
                        // }

                        $this->setPetColors($pet, $formSubmission);
                        $pet->save();

                        $this->info("Updated FOUND PET_ID={$pet->id} ($colors)");
                    }
                }
            }
        }

        $this->info('Done');
    }

    private function setPetColors(Pet $pet, FormSubmission $formSubmission): void
    {
        $coatColor1 = $formSubmission->fromPayload('pet_coat_color_1');
        $coatColor2 = $formSubmission->fromPayload('pet_coat_color_2');
        $coatColor3 = $formSubmission->fromPayload('pet_coat_color_3');

        if ($coatColor1 === '#00ff00') {
            $coatColor1 = null;
        }
        if ($coatColor2 === '#00ff00') {
            $coatColor2 = null;
        }
        if ($coatColor3 === '#00ff00') {
            $coatColor3 = null;
        }

        $pet->coat_color_1 = $coatColor1;
        $pet->coat_color_2 = $coatColor2;
        $pet->coat_color_3 = $coatColor3;
    }
}
