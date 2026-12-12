<?php

namespace App\Console\Commands\Support;

use App\Models\FormSubmission;
use App\Services\Process\ProcessReunitedDog;
use App\Utils\Enums\FormType;
use Illuminate\Console\Command;

class ProcessReunitedDogCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-reunited-dog {token}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(ProcessReunitedDog $processReunitedDog)
    {
        $token = $this->argument('token');

        $formSubmission = FormSubmission::where('event_id', $token)->first();

        if ($formSubmission->type !== FormType::REUNITED_DOG->value) {
            $this->error('Not a reunited dog');

            return;
        }

        $processReunitedDog->execute($formSubmission);
        $this->info('Done');
    }
}
