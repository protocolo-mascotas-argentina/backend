<?php

namespace App\Services\Credential;

use App\Models\Pet;
use App\Models\PetCredential;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfWrapper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Renders the printable credential: a credit-card sized front and back laid out
 * on an A4 sheet with cut marks, so it prints at any kiosco.
 *
 * Nothing is stored: the sheet is built on demand from the current version of
 * the card, so a reissued document can never be printed from stale data.
 */
class CredentialCardRenderer
{
    /**
     * How many characters, ellipsis included, each block may print. The boxes
     * on the card are fixed, so overflowing text would run over the disclaimer.
     */
    private const MARKS_LIMIT = 130;

    private const HEALTH_LIMIT = 120;

    private const BREED_LIMIT = 40;

    public function pdf(PetCredential $credential): PdfWrapper
    {
        return Pdf::loadView('pets.credential.card', $this->viewData($credential))->setPaper('a4');
    }

    /**
     * Everything the sheet prints, already cut to the size of the boxes that
     * hold it: the template only has room for what fits inside 85.6 × 54 mm.
     *
     * @return array{
     *     credential: PetCredential,
     *     pet: Pet|null,
     *     qr: string,
     *     photo: string|null,
     *     breed: string,
     *     marks: string|null,
     *     health: string|null,
     *     verifyUrl: string
     * }
     */
    public function viewData(PetCredential $credential): array
    {
        $pet = $credential->petable;

        return [
            'credential' => $credential,
            'pet' => $pet,
            'qr' => $this->qrDataUri($credential),
            'photo' => $this->photoDataUri($credential),
            'breed' => $this->trim($pet?->breed, self::BREED_LIMIT) ?? 'Sin determinar',
            'marks' => $this->marks($pet),
            'health' => $this->trim($credential->health_notes, self::HEALTH_LIMIT),
            'verifyUrl' => $this->verifyUrl($credential),
        ];
    }

    /**
     * Measurements first, then the written description: both compete for the
     * same two lines on the back, and a weight is easier to check than prose.
     */
    public function marks(?Pet $pet): ?string
    {
        $marks = collect([
            $pet?->weight_kg ? $pet->weight_kg.' kg' : null,
            $pet?->height_cm ? $pet->height_cm.' cm' : null,
            $pet?->tail_type?->label() ? 'cola '.mb_strtolower($pet->tail_type->label()) : null,
            $pet?->ear_type?->label() ? 'orejas '.mb_strtolower($pet->ear_type->label()) : null,
            trim((string) $pet?->description) ?: null,
        ])->filter()->implode(' · ');

        return $this->trim($marks, self::MARKS_LIMIT);
    }

    /**
     * The printed address has to be typeable: a card that only carries the
     * 20-character token url would send nobody anywhere. Cards with direct
     * access get their short url, the rest point at the landing page and let
     * the QR carry the token.
     */
    private function verifyUrl(PetCredential $credential): string
    {
        return Str::after($credential->shortUrl() ?? route('credential.landing'), '://');
    }

    private function trim(?string $text, int $limit): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : Str::limit($text, $limit - 1, '…');
    }

    public function filename(PetCredential $credential): string
    {
        return 'IDM-'.$credential->id.'-'.str($credential->pet_name)->slug().'.pdf';
    }

    /**
     * The QR always points at the token url: the printed number is for reading
     * out loud, the token is what a stranger's camera follows.
     */
    public function qrDataUri(PetCredential $credential): string
    {
        $svg = (string) QrCode::format('svg')
            ->size(320)
            ->margin(0)
            ->errorCorrection('M')
            ->generate($credential->publicUrl());

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * dompdf cannot fetch remote files under our CSP, so the photo travels
     * inside the document.
     */
    public function photoDataUri(PetCredential $credential): ?string
    {
        $path = $this->photoPath($credential);

        if ($path === null) {
            return null;
        }

        $contents = @file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode($contents);
    }

    private function photoPath(PetCredential $credential): ?string
    {
        $media = $credential->petable?->primaryPublicPhoto();

        if ($media !== null && is_readable($media->getPath())) {
            return $media->getPath();
        }

        $legacy = 'public/uploads/'.$credential->token.'/optimized.jpg';

        if (Storage::exists($legacy)) {
            return Storage::path($legacy);
        }

        $files = Storage::files('public/uploads/'.$credential->token);
        $jpgs = array_values(array_filter($files, static fn (string $file): bool => str_ends_with(strtolower($file), '.jpg')));

        return $jpgs === [] ? null : Storage::path($jpgs[0]);
    }
}
