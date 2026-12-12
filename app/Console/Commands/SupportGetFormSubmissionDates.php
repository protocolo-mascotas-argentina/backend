<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Utils\Enums\FormType;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SupportGetFormSubmissionDates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:support-get-form-submission-dates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $formSubmissions = FormSubmission::all();

        foreach ($formSubmissions as $formSubmission) {
            $dateString = $formSubmission->fromPayload('year').'-'.$formSubmission->fromPayload('month').'-'.$formSubmission->fromPayload('day');
            $this->info("{$formSubmission->id}|{$formSubmission->event_id}|{$dateString}");

            if ($formSubmission->type === FormType::LOST_DOG->value) {
                $lostPet = LostPet::where('token', $formSubmission->event_id)->first();
                if (! is_null($lostPet) && $this->ask('Fix?') === 'Y') {
                    $lostPet->lost_at = Carbon::parse($dateString);
                    $lostPet->save();
                    $this->info('Fixed');
                }
            }

            if ($formSubmission->type === FormType::FOUND_DOG->value) {
                $foundPet = FoundPet::where('token', $formSubmission->event_id)->first();
                if (! is_null($foundPet) && $this->ask('Fix?') === 'Y') {
                    $foundPet->found_at = Carbon::parse($dateString);
                    $foundPet->save();
                    $this->info('Fixed');
                }
            }
        }
    }
}
