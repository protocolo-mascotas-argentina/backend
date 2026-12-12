<?php

namespace App\Actions;

use App\Services\PublicApi\PublicPetQueryService;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Model;

/**
 * Builds schema.org JSON-LD for a public pet profile page.
 *
 * Honours the same privacy boundary as the public API: nothing is emitted for
 * non-public posts, contact info is never included, and coordinates are fuzzed.
 */
class BuildPetStructuredData
{
    private const TYPE_KEYWORDS = [
        'lost' => 'mascota perdida',
        'found' => 'mascota encontrada',
        'seen' => 'mascota avistada',
    ];

    public function __construct(private PublicPetQueryService $service) {}

    /**
     * @return array<string, mixed>|null
     */
    public function build(Model $post): ?array
    {
        if (! $this->service->isPublicPost($post)) {
            return null;
        }

        $pet = $post->petable;
        $location = $post->location;
        $type = $this->service->typeOf($post);
        $photo = $this->service->photoOf($post);
        $url = $post->petable_id ? route('pet.profile', $post->petable_id) : url()->current();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->getPostTitle(),
            'description' => $this->service->publicText($post->getPostDescription() ?: $post->getStory()),
            'image' => $photo['full'] ?? $photo['thumbnail'],
            'inLanguage' => 'es-AR',
            'datePublished' => $post->created_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'keywords' => self::TYPE_KEYWORDS[$type] ?? null,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Misión Mascota',
                'url' => config('app.url'),
            ],
            'about' => $this->animal($pet),
            'contentLocation' => $this->place($location),
        ], static fn ($value): bool => $value !== null && $value !== []);
    }

    /**
     * Encoded JSON-LD ready to embed in a <script type="application/ld+json"> tag.
     */
    public function toJson(Model $post): ?string
    {
        $data = $this->build($post);

        if ($data === null) {
            return null;
        }

        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function animal(?Model $pet): ?array
    {
        if ($pet === null) {
            return null;
        }

        $properties = array_values(array_filter([
            $this->property('especie', $this->speciesLabel($pet->species)),
            $this->property('raza', $pet->breed),
            $this->property('sexo', $pet->getGenderText()),
            $this->property('colores', $pet->formatted_coat_colors),
        ]));

        return array_filter([
            '@type' => 'Thing',
            'name' => $pet->name,
            'description' => $this->service->publicText($pet->description),
            'additionalProperty' => $properties,
        ], static fn ($value): bool => $value !== null && $value !== []);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function place(?Model $location): ?array
    {
        if ($location === null) {
            return null;
        }

        $lat = PublicPetQueryService::fuzzCoordinate($location->lat !== null ? (float) $location->lat : null);
        $lng = PublicPetQueryService::fuzzCoordinate($location->lng !== null ? (float) $location->lng : null);

        $geo = ($lat !== null && $lng !== null) ? [
            '@type' => 'GeoCoordinates',
            'latitude' => $lat,
            'longitude' => $lng,
        ] : null;

        return array_filter([
            '@type' => 'Place',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $location->city,
                'addressRegion' => $location->state,
                'addressCountry' => 'AR',
            ], static fn ($value): bool => $value !== null),
            'geo' => $geo,
        ], static fn ($value): bool => $value !== null && $value !== []);
    }

    /**
     * @return array<string, string>|null
     */
    private function property(string $name, ?string $value): ?array
    {
        if ($value === null || $value === '' || $value === 'Desconocido') {
            return null;
        }

        return [
            '@type' => 'PropertyValue',
            'name' => $name,
            'value' => $value,
        ];
    }

    private function speciesLabel(?string $species): ?string
    {
        return match ($species) {
            Species::DOG->value => 'Perro',
            Species::CAT->value => 'Gato',
            default => null,
        };
    }
}
