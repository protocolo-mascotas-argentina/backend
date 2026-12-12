<?php

namespace App\Services\Exchange;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Media\MediaGate;
use App\Services\QuickSearch\PiiRedactor;
use App\Services\Standards\MeidamDocumentValidator;
use App\Services\Standards\MeidamStandard;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * Turns one of our posts into the MEIDAM-AR document partners receive.
 *
 * Fields come from the frozen version the protocol targets, never from our
 * columns: a stored value the standard doesn't admit is left out rather than
 * sent, and a document that still fails validation isn't shared at all.
 *
 * The accessory details a lost or found family keeps for verifying a claim
 * never leave either, even though the standard admits them.
 */
class MeidamDocumentBuilder
{
    /**
     * The country names our locations store, by ISO 3166-1 alpha-2 code.
     *
     * @var array<string, string>
     */
    private const array COUNTRIES = ['argentina' => 'AR'];

    public function __construct(
        private MeidamStandard $standard,
        private MeidamDocumentValidator $validator,
        private MediaGate $gate,
        private PiiRedactor $redactor,
    ) {}

    public function version(): string
    {
        return ExchangeProtocol::DATA_VERSION;
    }

    /**
     * The document, or null when the post can't be described validly (for
     * example, a location without a known province).
     *
     * @return array<string, mixed>|null
     */
    public function build(LostPet|FoundPet|SeenPet $post, bool $withPhotos = true): ?array
    {
        $pet = $post->petable;

        if (! $pet instanceof Pet) {
            return null;
        }

        $pet->viewedThrough($post);

        $key = $post->kind()->value.'_pet';

        $document = [
            'meidam_version' => $this->version(),
            'pet' => $this->pet($pet, $withPhotos),
            $key => [
                ...$this->fields($key, fn (string $name): mixed => $this->freeText($name, $post->getAttribute($name)), except: ['location', 'origin']),
                'origin' => $this->origin($pet),
                'location' => $this->location($post),
            ],
        ];

        $errors = $this->validator->validate($document, $this->version());

        if ($errors !== []) {
            logger()->warning("MEIDAM-AR document for {$pet->reference()} is invalid; not shared.", $errors);

            return null;
        }

        return $document;
    }

    /**
     * @return array{publisher: string, id: string, url: string}
     */
    public function origin(Pet $pet): array
    {
        return [
            'publisher' => (string) config('biz.exchange.publisher'),
            'id' => $pet->reference(),
            'url' => route('pet.profile', $pet),
        ];
    }

    /**
     * Full-size public shots of the animal, see {@see Pet::publicPetShots()}.
     *
     * @return list<array{url: string, thumbnail_url: string}>
     */
    public function photos(Pet $pet): array
    {
        return $pet->publicPetShots()
            ->take(10)
            ->map(fn ($media): array => [
                'url' => $this->gate->url($media),
                'thumbnail_url' => $this->gate->url($media, 'thumb'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function pet(Pet $pet, bool $withPhotos): array
    {
        $fields = $this->fields('pet', fn (string $name): mixed => match ($name) {
            'collar_color' => $pet->publicCollarColor(),
            'collar_description' => $pet->publicCollarDescription(),
            'idtag_description' => $pet->publicIdtagDescription(),
            default => $this->freeText($name, $pet->getAttribute($name)),
        }, except: ['photos']);
        $photos = $withPhotos ? $this->photos($pet) : [];

        return $photos === [] ? $fields : [...$fields, 'photos' => $photos];
    }

    /**
     * Free-text fields leave with phones, emails, links and handles hidden:
     * contact never travels in a document, only {@see self::origin()}.
     */
    private function freeText(string $name, mixed $value): mixed
    {
        return in_array($name, ['description', 'storytelling'], true) && is_string($value)
            ? $this->redactor->hideContact($value)
            : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function location(LostPet|FoundPet|SeenPet $post): array
    {
        $location = $post->location;

        return $this->fields('location', fn (string $name): mixed => match ($name) {
            'country' => self::COUNTRIES[mb_strtolower(trim((string) $location->country))] ?? null,
            'lat', 'lng' => $location->{$name} === null ? null : round((float) $location->{$name}, 3),
            default => $location->getAttribute($name),
        });
    }

    /**
     * Every documented field of an entity whose value the standard admits.
     *
     * @param  callable(string): mixed  $read
     * @param  list<string>  $except
     * @return array<string, mixed>
     */
    private function fields(string $entity, callable $read, array $except = []): array
    {
        return $this->definitions($entity)
            ->except($except)
            ->map(fn (array $field, string $name): mixed => $this->normalize($field, $read($name)))
            ->filter(fn (mixed $value, string $name): bool => $value !== null && $this->admits($this->definitions($entity)[$name], $value))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function normalize(array $field, mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return match (true) {
            ($field['format'] ?? null) === 'date' => $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string) $value, 0, 10),
            $field['type'] === 'boolean' => (bool) $value,
            $field['type'] === 'integer' => is_numeric($value) ? (int) $value : null,
            $field['type'] === 'number' => is_numeric($value) ? (float) $value : null,
            $field['type'] === 'string' => is_scalar($value) ? trim((string) $value) : null,
            default => $value,
        };
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function admits(array $field, mixed $value): bool
    {
        $palettes = $this->spec()['palettes'];

        return match (true) {
            isset($field['values']) => in_array($value, array_column($field['values'], 'code'), true),
            isset($field['palette']) => in_array($value, array_column($palettes[$field['palette']], 'code'), true),
            isset($field['maxLength']) => mb_strlen($value) <= $field['maxLength'],
            isset($field['minimum'], $field['maximum']) => $value >= $field['minimum'] && $value <= $field['maximum'],
            default => $value !== '',
        };
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private function definitions(string $entity): Collection
    {
        return collect(collect($this->spec()['entities'])->firstWhere('key', $entity)['groups'])
            ->flatMap(fn (array $group): array => $group['fields'])
            ->keyBy('name');
    }

    /**
     * @return array<string, mixed>
     */
    private function spec(): array
    {
        return once(fn (): array => $this->standard->read($this->version()));
    }
}
