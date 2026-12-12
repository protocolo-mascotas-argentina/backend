<?php

namespace App\Http\Controllers;

use App\Services\Legal\PrivacyArchive;
use Illuminate\Contracts\View\View;

class PrivacyPolicyController extends Controller
{
    public function __construct(private PrivacyArchive $archive)
    {
        // ...
    }

    public function index(): View
    {
        return view('landing.legal.document', $this->payload($this->archive->live(), null));
    }

    public function versions(): View
    {
        return view('landing.legal.versions', [
            'title' => $this->archive->label(),
            'intro' => 'Lo que hacemos con tus datos cambia cuando cambia el servicio. '
                .'Acá está cada versión de esta política, por fecha de publicación.',
            'versions' => $this->archive->versions(),
            'liveRoute' => 'privacy',
            'versionRoute' => 'privacy.version',
        ]);
    }

    public function version(string $version): View
    {
        $privacy = $this->archive->read($version);

        abort_if($privacy === null, 404);

        return view('landing.legal.document', $this->payload($privacy, $version));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $document, ?string $version): array
    {
        return [
            'title' => $this->archive->label(),
            'document' => $document,
            'version' => $version,
            'liveRoute' => 'privacy',
            'versionsRoute' => 'privacy.versions',
        ];
    }
}
