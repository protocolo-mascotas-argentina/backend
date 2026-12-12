<?php

namespace App\Console\Commands\Support;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Utils\Enums\FormType;
use Illuminate\Console\Command;

class LinkFormSubmissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:link-form-submissions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Links orphan Form Sumbissions with lost/found pets';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $formSubmissions = FormSubmission::whereNull('reportable_id')->get();

        foreach ($formSubmissions as $formSubmission) {
            if ($formSubmission->type === FormType::LOST_DOG->value) {
                $lostPet = LostPet::where('token', $formSubmission->event_id)->first();
                if (! is_null($lostPet)) {

                    $formSubmission->reportable()->associate($lostPet);
                    $formSubmission->save();

                    $this->info("Linked {$formSubmission->event_id}");
                }
            }

            if ($formSubmission->type === FormType::FOUND_DOG->value) {
                $foundPet = FoundPet::where('token', $formSubmission->event_id)->first();
                if (! is_null($foundPet)) {

                    $formSubmission->reportable()->associate($foundPet);
                    $formSubmission->save();

                    $this->info("Linked {$formSubmission->event_id}");
                }
            }
        }
    }
}
