<?php

namespace App\Console\Commands\Background;

use App\Models\FormSubmission;
use App\Utils\Enums\FormType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * An IDM form that never became a card leaves a folder of photos nobody will
 * print. After the draft window we drop the images.
 *
 * The submission itself is kept: it is the immutable record of what the family
 * filled in, and the only thing that can reissue the document later.
 */
class CleanupCredentialDrafts extends Command
{
    protected $signature = 'app:cleanup-credential-drafts';

    protected $description = 'Drop the photos staged for IDM forms that never became a card';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('biz.credential.draft_ttl_days', 30));

        $abandoned = FormSubmission::query()
            ->whereIn('type', [FormType::CREDENTIAL_DOG->value, FormType::CREDENTIAL_CAT->value])
            ->whereNull('reportable_id')
            ->where('created_at', '<', $cutoff)
            ->get();

        $purged = 0;

        foreach ($abandoned as $submission) {
            $folder = public_path('storage/uploads/'.$submission->event_id);

            if (! File::isDirectory($folder)) {
                continue;
            }

            File::deleteDirectory($folder);
            $purged++;

            $this->line("Fotos descartadas de {$submission->event_id}");
        }

        $this->info("Carpetas de fotos limpiadas: {$purged}.");

        return self::SUCCESS;
    }
}
