<?php

namespace App\Services\Legal;

class TermsArchive extends LegalDocumentArchive
{
    public function documentPath(): string
    {
        return 'terms-and-conditions.md';
    }

    public function archivePath(): string
    {
        return 'archive/terms';
    }

    public function label(): string
    {
        return 'Términos y Condiciones';
    }
}
