<?php

namespace App\Services\QuickSearch;

use App\Enums\PetPostKind;
use App\Enums\QuickSearchIntent;
use Illuminate\Support\Carbon;

/**
 * What {@see QueryParser} understood from the text a user typed: the intent,
 * the animal, where and when. Every field is optional; a field the user did not
 * mention is null, never a guess.
 *
 * Kept as plain data so it can be cached, stored on the search and replayed.
 */
final class ParsedQuery
{
    /**
     * @param  array<int, string>  $coatColors  Palette hex codes, most surface first.
     * @param  array<int, string>  $marks  Distinctive marks, short and lower case.
     */
    public function __construct(
        public readonly ?QuickSearchIntent $intent = null,
        public readonly ?string $species = null,
        public readonly ?string $gender = null,
        public readonly ?int $size = null,
        public readonly ?int $coatLength = null,
        public readonly array $coatColors = [],
        public readonly ?string $breed = null,
        public readonly ?string $place = null,
        public readonly ?Carbon $eventDate = null,
        public readonly array $marks = [],
        public readonly ?bool $collar = null,
        public readonly ?string $collarColor = null,
        public readonly ?bool $idtag = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $date = $data['event_date'] ?? null;

        return new self(
            intent: QuickSearchIntent::tryFrom((string) ($data['intent'] ?? '')),
            species: in_array($data['species'] ?? null, ['D', 'C'], true) ? $data['species'] : null,
            gender: in_array($data['gender'] ?? null, ['M', 'F'], true) ? $data['gender'] : null,
            size: self::between($data['size'] ?? null, 1, 5),
            coatLength: self::between($data['coat_length'] ?? null, 0, 3),
            coatColors: array_values(array_filter(
                array_map(fn ($color): string => strtoupper(trim((string) $color)), (array) ($data['coat_colors'] ?? [])),
                fn (string $color): bool => (bool) preg_match('/^#[0-9A-F]{6}$/', $color)
            )),
            breed: self::text($data['breed'] ?? null),
            place: self::text($data['place'] ?? null),
            eventDate: is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                ? Carbon::createFromFormat('Y-m-d', $date)->startOfDay()
                : null,
            marks: array_values(array_unique(array_filter(array_map(
                fn ($mark): ?string => self::text(is_scalar($mark) ? mb_strtolower((string) $mark) : null),
                (array) ($data['marks'] ?? [])
            )))),
            collar: self::flag($data['collar'] ?? null),
            collarColor: is_string($data['collar_color'] ?? null) && preg_match('/^#[0-9A-F]{6}$/i', $data['collar_color'])
                ? strtoupper($data['collar_color'])
                : null,
            idtag: self::flag($data['idtag'] ?? null),
        );
    }

    /**
     * @return array{intent: ?string, species: ?string, gender: ?string, size: ?int, coat_length: ?int, coat_colors: array<int, string>, breed: ?string, place: ?string, event_date: ?string, marks: array<int, string>, collar: ?bool, collar_color: ?string, idtag: ?bool}
     */
    public function toArray(): array
    {
        return [
            'intent' => $this->intent?->value,
            'species' => $this->species,
            'gender' => $this->gender,
            'size' => $this->size,
            'coat_length' => $this->coatLength,
            'coat_colors' => $this->coatColors,
            'breed' => $this->breed,
            'place' => $this->place,
            'event_date' => $this->eventDate?->format('Y-m-d'),
            'marks' => $this->marks,
            'collar' => $this->collar,
            'collar_color' => $this->collarColor,
            'idtag' => $this->idtag,
        ];
    }

    /**
     * The kinds of post that can answer this search; all three when the intent
     * is unclear.
     *
     * @return array<int, PetPostKind>
     */
    public function searchedKinds(): array
    {
        return $this->intent?->searchedKinds() ?? PetPostKind::cases();
    }

    /**
     * Whether anything about the animal itself was said, beyond its species.
     */
    public function describesAnimal(): bool
    {
        return $this->gender !== null
            || $this->size !== null
            || $this->coatLength !== null
            || $this->coatColors !== []
            || $this->breed !== null;
    }

    /**
     * Whether an accessory was mentioned the pet could be wearing: a collar
     * (of a colour or not) or an id tag. "Sin collar" is not one: accessories
     * fall off and get removed, so their absence proves nothing.
     */
    public function mentionsAccessories(): bool
    {
        return $this->collar === true || $this->collarColor !== null || $this->idtag === true;
    }

    /**
     * Fill the physical traits the text left out with what a photo showed.
     * What the user wrote always wins over the photo.
     *
     * @param  array{size?: ?int, coat_length?: ?int, coat_colors?: array<int, string>}  $attributes
     */
    public function completedWith(array $attributes): self
    {
        $data = $this->toArray();
        $data['size'] ??= $attributes['size'] ?? null;
        $data['coat_length'] ??= $attributes['coat_length'] ?? null;

        if ($data['coat_colors'] === []) {
            $data['coat_colors'] = $attributes['coat_colors'] ?? [];
        }

        return self::fromArray($data);
    }

    /**
     * The parser answers yes / no / unknown ("Y", "N", "unknown"); stored
     * searches carry booleans.
     */
    private static function flag(mixed $value): ?bool
    {
        return match (true) {
            $value === true, $value === 'Y' => true,
            $value === false, $value === 'N' => false,
            default => null,
        };
    }

    private static function between(mixed $value, int $min, int $max): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number >= $min && $number <= $max ? $number : null;
    }

    private static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : mb_substr($text, 0, 120);
    }
}
