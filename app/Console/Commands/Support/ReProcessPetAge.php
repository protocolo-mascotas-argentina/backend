<?php

namespace App\Console\Commands\Support;

use App\Services\Process\AgeEstimator\AgeEstimator;
use App\Services\Reprocess\FormReprocessor;
use Illuminate\Console\Command;

class ReProcessPetAge extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-pet-age';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess pet age';

    /**
     * Execute the console command.
     */
    public function handle(FormReprocessor $formReprocessor, AgeEstimator $ageEstimator)
    {
        $formReprocessor->process(function ($formSubmission, $post) use ($ageEstimator) {
            $pet = $post->petable;

            $estimate = $formSubmission->fromPayload('pet_age_estimate');
            $age = $formSubmission->fromPayload('pet_age');
            $magnitude = $formSubmission->fromPayload('pet_age_unit');

            $dateOfBirth = $ageEstimator
                ->withRefDate($post->created_at)
                ->estimate($estimate)
                ->calculate($age, $magnitude)
                ->get();

            $diffInDays = abs($pet->date_of_birth->diffInDays($dateOfBirth));
            $age1 = $pet->date_of_birth->diffInYears();
            $age2 = $dateOfBirth->diffInYears();
            if ($diffInDays > 900) {
                $this->warn("Check Date Of Birth PET='{$pet->id}' TOKEN='{$post->token}' VALID_DATE='{$dateOfBirth}' SET_DATE='{$pet->date_of_birth}' DIFF='{$diffInDays}' AME='{$age},{$magnitude},{$estimate}' {$age1} => {$age2} U={$post->user_id}");
            }

            logger()->info("Re-processed Pet Age TOKEN='{$post->token}'");

        });

        $this->info('Done');
    }
}
