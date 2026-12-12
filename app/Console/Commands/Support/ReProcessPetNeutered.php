<?php

namespace App\Console\Commands\Support;

use App\Models\Pet;
use App\Services\Reprocess\FormReprocessor;
use Illuminate\Console\Command;

class ReProcessPetNeutered extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-pet-neutered';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess pet neutered';

    /**
     * Execute the console command.
     */
    public function handle(FormReprocessor $formReprocessor)
    {
        $formReprocessor->process(function ($formSubmission, $post) {
            $neutered = $formSubmission->fromPayload('pet_neutered');
            $pet = $post->petable;
            if ($pet instanceof Pet) {
                if (! is_null($neutered) && is_string($neutered)) {
                    $pet->is_neutered = $neutered;
                    $pet->save();
                    logger()->info("Re-processed pet neutered PET_ID='{$pet->id}' TOKEN='{$post->token}'");
                }
            }
        });

        $this->info('Done');
    }
}
