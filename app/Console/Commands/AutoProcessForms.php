<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Utils\Factories\ProcessFactory;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoProcessForms extends Command
{
    protected $signature = 'app:auto-process-forms';

    protected $description = 'Process lost, found, seen form submissions for all species';

    public function handle(ProcessFactory $processFactory)
    {
        $formSubmissions = FormSubmission::whereNull('reportable_id')->where('process_count', '<=', 2)->get();

        foreach ($formSubmissions as $formSubmission) {
            $formSubmission->increaseCount();

            try {

                DB::beginTransaction();

                $processor = ProcessFactory::make($formSubmission->type);

                if (is_null($processor)) {
                    logger()->info("Could not process {{$formSubmission->event_id}}");
                    DB::rollback();

                    continue;
                }

                $processor->execute($formSubmission);

                $this->info("Processing {$formSubmission->event_id}");
                logger()->info("Processing {$formSubmission->event_id}");

                DB::commit();
            } catch (Exception $e) {
                $this->error("Failed process for {$formSubmission->event_id}. ERR: {$e->getMessage()}");
                logger()->error("Failed process for {$formSubmission->event_id}. ERR: {$e->getMessage()}");
                DB::rollback();
            }
        }

        $this->info('Done');
    }
}
