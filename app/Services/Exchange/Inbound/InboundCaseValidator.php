<?php

namespace App\Services\Exchange\Inbound;

use App\Models\ExchangePartner;
use App\Services\Exchange\ExchangeProtocol;
use App\Services\Standards\MeidamDocumentValidator;
use Illuminate\Support\Carbon;

/**
 * What POST /meidam/v1/cases accepts, on top of a valid MEIDAM-AR document:
 * a found case of the partner's own, with photos to show, a recent date and a
 * place we can put on the map. A document carries no contact fields at all
 * (the standard has none and the validator refuses unknown keys), so contact
 * can only arrive inside free text, which the publisher hides.
 */
class InboundCaseValidator
{
    public const string CASE_KEY = 'found_pet';

    public function __construct(private MeidamDocumentValidator $validator) {}

    /**
     * Errors by field path in dot notation; empty when the push is acceptable.
     *
     * @param  array<mixed>  $document
     * @return array<string, list<string>>
     */
    public function validate(ExchangePartner $partner, array $document): array
    {
        $errors = $this->validator->validate($document, ExchangeProtocol::DATA_VERSION);

        if ($errors !== []) {
            return $errors;
        }

        if (! isset($document[self::CASE_KEY])) {
            return [self::CASE_KEY => ['Solo se aceptan casos found_pet.']];
        }

        $case = $document[self::CASE_KEY];

        $this->origin($partner, $case['origin'], $errors);
        $this->photos((array) ($document['pet']['photos'] ?? []), $errors);
        $this->date((string) $case['found_at'], $errors);
        $this->location((array) $case['location'], $errors);

        return $errors;
    }

    /**
     * @param  array{publisher: string, id: string, url: string}  $origin
     * @param  array<string, list<string>>  $errors
     */
    private function origin(ExchangePartner $partner, array $origin, array &$errors): void
    {
        if ($origin['publisher'] !== $partner->publisher) {
            $errors['found_pet.origin.publisher'][] = "Solo se publican casos propios: se espera {$partner->publisher}.";

            return;
        }

        if (str_contains($origin['id'], '/')) {
            $errors['found_pet.origin.id'][] = 'Sin barras (/): el identificador va en la ruta de /cases/inbound/{id}.';
        }

        $host = strtolower((string) parse_url($origin['url'], PHP_URL_HOST));

        if (parse_url($origin['url'], PHP_URL_SCHEME) !== 'https' || ($host !== $partner->publisher && ! str_ends_with($host, '.'.$partner->publisher))) {
            $errors['found_pet.origin.url'][] = "Tiene que ser una dirección https de {$partner->publisher}.";
        }
    }

    /**
     * @param  array<mixed>  $photos
     * @param  array<string, list<string>>  $errors
     */
    private function photos(array $photos, array &$errors): void
    {
        $max = (int) config('biz.exchange.inbound.max_photos');

        if ($photos === [] || count($photos) > $max) {
            $errors['pet.photos'][] = "Entre 1 y {$max} fotos.";

            return;
        }

        foreach (array_values($photos) as $index => $photo) {
            if (parse_url((string) ($photo['url'] ?? ''), PHP_URL_SCHEME) !== 'https') {
                $errors["pet.photos.{$index}.url"][] = 'Tiene que ser una dirección https.';
            }
        }
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    private function date(string $foundAt, array &$errors): void
    {
        $date = Carbon::parse($foundAt)->startOfDay();
        $maxAge = (int) config('biz.exchange.inbound.max_age_days');

        if ($date->isFuture()) {
            $errors['found_pet.found_at'][] = 'No puede ser una fecha futura.';
        } elseif ($date->lt(today()->subDays($maxAge))) {
            $errors['found_pet.found_at'][] = "Solo se aceptan hallazgos de los últimos {$maxAge} días.";
        }
    }

    /**
     * @param  array<string, mixed>  $location
     * @param  array<string, list<string>>  $errors
     */
    private function location(array $location, array &$errors): void
    {
        $hasCoordinates = isset($location['lat'], $location['lng']);

        if (! $hasCoordinates && blank($location['city'] ?? null)) {
            $errors['found_pet.location'][] = 'Hace falta lat y lng, o state y city.';

            return;
        }

        foreach (['lat', 'lng'] as $axis) {
            if (isset($location[$axis]) && round((float) $location[$axis], 3) != $location[$axis]) {
                $errors["found_pet.location.{$axis}"][] = 'Hasta tres decimales.';
            }
        }
    }
}
