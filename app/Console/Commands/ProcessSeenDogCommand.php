<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Services\Process\ProcessSeenDog;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessSeenDogCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-seen-dog {token}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process seen dog form submission';

    /**
     * Execute the console command.
     */
    public function handle(ProcessSeenDog $processSeenDog)
    {
        $token = $this->argument('token');

        $formSubmission = FormSubmission::where('event_id', $token)->first();

        if (is_null($formSubmission)) {
            $this->error('Not found');

            return;
        }

        try {
            DB::beginTransaction();
            $processSeenDog->execute($formSubmission);
            DB::commit();
        } catch (Exception $e) {
            $this->error("Failed process for {$formSubmission->event_id}. ERR:{$e->getMessage()}");
            DB::rollback();
        }

        $this->info('Done');

    }
}
