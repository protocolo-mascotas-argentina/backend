<?php

namespace App\Console\Commands;

use App\Services\Legal\LegalDocumentArchive;
use App\Services\Legal\TermsArchive;
use Illuminate\Console\Command;

class ArchiveLegalDocuments extends Command
{
    protected $signature = 'app:archive-legal-documents';

    protected $description = 'Snapshot the legal documents so the version a family agreed to stays readable';

    public function handle(TermsArchive $terms): int
    {
        $this->archive($terms);

        return self::SUCCESS;
    }

    private function archive(LegalDocumentArchive $archive): void
    {
        $version = $archive->snapshot();

        if ($version === null) {
            $this->info($archive->label().': sin cambios desde la última versión archivada.');

            return;
        }

        $this->info($archive->label().': archivada como '.$version.'.');
    }
}
