<?php

namespace App\Jobs;

use App\Models\FormSubmission;
use App\Utils\Factories\ProcessFactory;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\DBAL\Driver\Exception as DBALException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessFormSubmissionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public FormSubmission $formSubmission
    ) {}

    public function handle(): void
    {
        $this->formSubmission->increaseCount();

        try {
            DB::beginTransaction();

            $processor = ProcessFactory::make($this->formSubmission->type);

            if (is_null($processor)) {
                Log::warning("Could not process {$this->formSubmission->event_id}");
                DB::rollBack();

                return;
            }

            $processor->execute($this->formSubmission);

            Log::info("Processed {$this->formSubmission->event_id}");
            DB::commit();
        } catch (QueryException|Exception|DBALException $e) {
            Log::error("Failed processing {$this->formSubmission->event_id}: {$e->getMessage()}");
            DB::rollBack();
        }
    }
}
