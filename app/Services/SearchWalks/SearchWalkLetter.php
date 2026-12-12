<?php

namespace App\Services\SearchWalks;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * The open letter a family pastes next to their flyer at vets and pet shops,
 * inviting the barrio to the caminatas solidarias. It speaks for the zone,
 * never for one pet: families write their own pet and code in the blanks, so
 * no case gets ahead of another on the wall. The QR carries the printing
 * case's reference only to count which letters bring walkers in.
 *
 * @phpstan-type LetterData array{zone: ?string, landingUrl: string, website: string, qr: string, logo: string, rows: int, printedAt: Carbon, validUntil: Carbon}
 */
class SearchWalkLetter
{
    /** Six lines, two pets per line: twelve families fit on one letter. */
    public const int ROWS = 6;

    public const string REF_SESSION_KEY = 'search_walks_ref';

    public function __construct(private SearchWalkRoster $roster) {}

    /**
     * The barrio the letter offers before the family corrects it.
     */
    public function suggestedZone(LostPet|FoundPet $post): ?string
    {
        return $this->roster->zoneLabel($post->location);
    }

    public function pdf(Pet $pet, ?string $zone): DomPdf
    {
        return Pdf::loadView('search-walks.letter-pdf', $this->viewData($pet, $zone))->setPaper('a4');
    }

    /**
     * @return LetterData
     */
    public function viewData(Pet $pet, ?string $zone): array
    {
        $printedAt = now();
        $landingUrl = route('search-walks.index', ['ref' => $pet->referenceCompact()]).'#sumarte';

        return [
            'zone' => filled($zone) ? trim($zone) : null,
            'landingUrl' => $landingUrl,
            'website' => preg_replace('#^https?://(www\.)?#', '', route('search-walks.index')),
            'qr' => $this->qrDataUri($landingUrl),
            'logo' => $this->logoDataUri(),
            'rows' => self::ROWS,
            'printedAt' => $printedAt,
            'validUntil' => $printedAt->copy()->addDays((int) config('biz.search_walks.letter_days', 90)),
        ];
    }

    /**
     * dompdf cannot fetch remote files, so the QR travels inside the PDF.
     */
    private function qrDataUri(string $url): string
    {
        $svg = (string) QrCode::format('svg')
            ->size(320)
            ->margin(0)
            ->errorCorrection('M')
            ->generate($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private function logoDataUri(): string
    {
        $contents = (string) file_get_contents(public_path('img/logo/misionmascota-logo-horizontal.png'));

        return 'data:image/png;base64,'.base64_encode($contents);
    }
}
