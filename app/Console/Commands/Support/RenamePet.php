<?php

namespace App\Console\Commands\Support;

use App\Actions\RenamePet as RenamePetAction;
use App\Models\FormSubmission;
use Illuminate\Console\Command;

class RenamePet extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:rename-pet {token} {oldName} {newName} {reason}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rename pet from form submission to reportable and pet';

    public function __construct(private RenamePetAction $renamePet)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $token = $this->argument('token');
        $oldName = $this->argument('oldName');
        $newName = $this->argument('newName');
        $reason = $this->argument('reason');

        $formSubmission = FormSubmission::where('event_id', $token)->first();

        $pet = $formSubmission?->reportable?->petable;

        if ($pet === null) {
            $this->error("No pet found for token '{$token}'.");

            return self::FAILURE;
        }

        if ($pet->name != $oldName) {
            logger()->warning("RENAME VALIDATION ERROR PET_ID={$pet->id} '{$oldName}' but expected '{$pet->name}'");
            $this->error("Old name mismatch: expected '{$pet->name}', got '{$oldName}'.");

            return self::FAILURE;
        }

        $this->renamePet->execute($pet, $newName, $reason);

        $this->info('Renamed');

        return self::SUCCESS;
    }
}
