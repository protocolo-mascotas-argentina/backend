<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Models\ReunitedPet;
use App\Services\Process\ProcessReunitedPet;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessReunitedPetCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-reunited-pet {token} {--bypass-consent : Create the testimonial even without the user consent flag}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process reunited pet form submission';

    /**
     * Execute the console command.
     */
    public function handle(ProcessReunitedPet $processReunitedPet): void
    {
        $token = $this->argument('token');
        $bypassConsent = (bool) $this->option('bypass-consent');

        $formSubmission = FormSubmission::where('event_id', $token)->first();

        if (is_null($formSubmission)) {
            $this->error('Not found');

            return;
        }

        try {
            DB::beginTransaction();

            $reunitedPet = $formSubmission->reportable;

            if ($reunitedPet instanceof ReunitedPet) {
                $pet = $reunitedPet->lost?->petable ?? $reunitedPet->found?->petable;
                $processReunitedPet->bridgeTestimonial($formSubmission, $reunitedPet, $pet, $bypassConsent);
            } else {
                $processReunitedPet->execute($formSubmission, $bypassConsent);
            }

            DB::commit();
        } catch (Exception $e) {
            $this->error("Failed process for {$formSubmission->event_id}. ERR:{$e->getMessage()}");
            DB::rollback();

            return;
        }

        $this->info('Done');
    }
}
