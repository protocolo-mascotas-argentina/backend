<?php

namespace App\Http\Controllers;

use App\Services\Legal\TermsArchive;
use Illuminate\Contracts\View\View;

class TermsAndConditionsController extends Controller
{
    public function __construct(private TermsArchive $archive)
    {
        // ...
    }

    public function index(): View
    {
        return view('landing.legal.document', [...$this->payload($this->archive->live(), null), 'animalLaw' => true]);
    }

    public function versions(): View
    {
        return view('landing.legal.versions', [
            'title' => $this->archive->label(),
            'intro' => 'Un servicio que contrataste se rige por los términos vigentes el día que lo pagaste. '
                .'Acá están, por fecha de publicación.',
            'versions' => $this->archive->versions(),
            'liveRoute' => 'terms',
            'versionRoute' => 'terms.version',
        ]);
    }

    /**
     * The terms as they stood on a given day: what a family who paid back then
     * actually agreed to.
     */
    public function version(string $version): View
    {
        $terms = $this->archive->read($version);

        abort_if($terms === null, 404);

        return view('landing.legal.document', $this->payload($terms, $version));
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
            'liveRoute' => 'terms',
            'versionsRoute' => 'terms.versions',
        ];
    }
}
