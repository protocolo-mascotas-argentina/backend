<?php

namespace App\Services\Legal;

class PrivacyArchive extends LegalDocumentArchive
{
    public function documentPath(): string
    {
        return 'privacy-policy.md';
    }

    public function archivePath(): string
    {
        return 'archive/privacy';
    }

    public function label(): string
    {
        return 'Política de Privacidad';
    }
}
