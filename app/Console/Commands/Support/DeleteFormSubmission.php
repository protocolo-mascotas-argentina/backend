<?php

namespace App\Console\Commands\Support;

use App\Actions\PurgeFormSubmission;
use App\Models\FormSubmission;
use Illuminate\Console\Command;

class DeleteFormSubmission extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:delete-form-submission {token} {--force : Skip the confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete a form submission for good, along with the post, pet, contact and location it created';

    /**
     * Execute the console command.
     */
    public function handle(PurgeFormSubmission $purgeFormSubmission): int
    {
        $token = (string) $this->argument('token');

        $formSubmission = FormSubmission::withTrashed()->where('event_id', $token)->first();

        if ($formSubmission === null) {
            $this->error("No form submission found for token '{$token}'.");

            return self::FAILURE;
        }

        $this->line("Form submission #{$formSubmission->id} ({$formSubmission->type}) created {$formSubmission->created_at}");

        if (! $this->option('force') && ! $this->confirm("Delete {$token} and everything it created? This cannot be undone.")) {
            $this->comment('Nothing was deleted.');

            return self::SUCCESS;
        }

        $summary = $purgeFormSubmission->execute($formSubmission);

        $this->table(['What', 'Deleted'], [
            ['Form submission', '#'.$summary['form_submission'].' ('.$summary['event_id'].')'],
            ['Post', $summary['post'] ?? 'none linked'],
            ['Pet', $summary['pet'] === null ? 'none linked' : '#'.$summary['pet']],
            ['Contact', $this->describeShared($summary['contact'], $summary['kept_contact'])],
            ['Location', $this->describeShared($summary['location'], $summary['kept_location'])],
        ]);

        $this->info("Form submission {$token} was deleted for good.");

        return self::SUCCESS;
    }

    private function describeShared(?int $id, bool $kept): string
    {
        if ($kept) {
            return 'kept (shared with another post)';
        }

        return $id === null ? 'none linked' : '#'.$id;
    }
}
