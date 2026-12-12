<?php

namespace App\Console\Commands\Support;

use App\Models\Pet;
use App\Services\Reprocess\FormReprocessor;
use Illuminate\Console\Command;

class ReProcessPetEyesColors extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-pet-eyes-colors';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess pet eyes colors';

    /**
     * Execute the console command.
     */
    public function handle(FormReprocessor $formReprocessor)
    {
        $formReprocessor->process(function ($formSubmission, $post) {
            $eyesColor = $formSubmission->fromPayload('pet_eyes_color');
            $pet = $post->petable;
            if ($pet instanceof Pet) {
                if (! is_null($eyesColor) && $eyesColor !== '#00ff00') {
                    $pet->eyes_color = $eyesColor;
                    $pet->save();
                    logger()->info("Re-processed pet eye color PET_ID='{$pet->id}' TOKEN='{$post->token}'");
                }
            }
        });

        $this->info('Done');
    }
}
