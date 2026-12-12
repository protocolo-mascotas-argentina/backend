<?php

namespace App\Services\Comparison;

use App\Models\Pet;
use App\Models\PetComparison;
use App\Utils\Enums\Collar;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\Species;

/**
 * Turns the two pets of a comparison into a row-by-row reading of what matches
 * and what does not.
 *
 * The engine's percentage says how close they are; this says *why*, which is
 * what a family actually looks at before deciding whether to vote or claim the
 * coincidence as theirs.
 */
class ComparisonTraits
{
    public const MATCH = 'match';

    /** Cerca: no es igual, pero está dentro de lo esperable. */
    public const NEAR = 'near';

    /** Lejos: podría ser, pero ya cuesta explicarlo. */
    public const LOOSE = 'loose';

    public const DIFFER = 'differ';

    public const UNKNOWN = 'unknown';

    /**
     * @return array<int, array{label: string, lost: string, found: string, status: string, note: ?string}>
     */
    public function rows(PetComparison $comparison): array
    {
        return $this->rowsFor($this->petOf($comparison->lostPet?->petable), $this->petOf($comparison->foundPet?->petable));
    }

    /**
     * The same reading for any two pets, compared or not.
     *
     * @return array<int, array{label: string, lost: string, found: string, status: string, note: ?string}>
     */
    public function rowsFor(?Pet $lost, ?Pet $found): array
    {
        return [
            $this->row('Especie', $lost?->species, $found?->species, fn (?string $value): ?string => $this->species($value)),
            $this->row('Sexo', $lost?->gender, $found?->gender, fn (?string $value): ?string => $this->gender($value)),
            $this->row('Raza', $lost?->breed, $found?->breed),
            $this->row('Porte', $lost?->size, $found?->size, fn ($value): ?string => $this->size($value)),
            $this->row('Pelaje', $lost?->coat_length, $found?->coat_length, fn ($value): ?string => $this->coatLength($value)),
            $this->row('Cola', $lost?->tail_length, $found?->tail_length, fn ($value): ?string => $this->tail($value)),
            $this->row('Castrado', $lost?->is_neutered, $found?->is_neutered, fn (?string $value): ?string => $this->neutered($value)),
            $this->row('Collar', $lost?->collar, $found?->collar, fn (?string $value): ?string => $this->collar($value)),
            $this->ageRow($lost?->age(), $found?->age()),
        ];
    }

    /**
     * Edad declarada, leída con tolerancia.
     *
     * Casi nadie sabe la edad exacta de la mascota que perdió, y menos todavía
     * quien la encontró: se estima a ojo. Una diferencia chica no dice nada, y
     * sólo a partir de varios años pasa a ser un argumento en contra.
     *
     * @return array{label: string, lost: string, found: string, status: string, note: ?string}
     */
    private function ageRow(?int $lost, ?int $found): array
    {
        if ($lost === null || $found === null) {
            return [
                'label' => 'Edad',
                'lost' => $lost === null ? 'Sin dato' : "{$lost} años",
                'found' => $found === null ? 'Sin dato' : "{$found} años",
                'status' => self::UNKNOWN,
                'note' => null,
            ];
        }

        $difference = abs($lost - $found);

        return [
            'label' => 'Edad',
            'lost' => "{$lost} años",
            'found' => "{$found} años",
            'status' => match (true) {
                $difference <= 2 => self::MATCH,
                $difference <= 5 => self::NEAR,
                $difference < 7 => self::LOOSE,
                default => self::DIFFER,
            },
            'note' => $difference === 0
                ? 'misma edad estimada'
                : $difference.' '.($difference === 1 ? 'año' : 'años').' de diferencia',
        ];
    }

    /**
     * Coat colours are compared as sets: two pets share a colour or they do not.
     *
     * @return array{lost: array<int, string>, found: array<int, string>, status: string}
     */
    public function coatColors(PetComparison $comparison): array
    {
        return $this->coatColorsFor($this->petOf($comparison->lostPet?->petable), $this->petOf($comparison->foundPet?->petable));
    }

    /**
     * @return array{lost: array<int, string>, found: array<int, string>, status: string}
     */
    public function coatColorsFor(?Pet $lostPet, ?Pet $foundPet): array
    {
        $lost = $this->colorsOf($lostPet);
        $found = $this->colorsOf($foundPet);

        $status = match (true) {
            $lost === [] || $found === [] => self::UNKNOWN,
            array_intersect($lost, $found) !== [] => self::MATCH,
            default => self::DIFFER,
        };

        return ['lost' => $lost, 'found' => $found, 'status' => $status];
    }

    /**
     * @param  callable(mixed): ?string  $formatter
     * @return array{label: string, lost: string, found: string, status: string, note: ?string}
     */
    private function row(string $label, mixed $lost, mixed $found, ?callable $formatter = null): array
    {
        $formatter ??= fn (mixed $value): ?string => $this->text($value);

        $lostLabel = $formatter($lost);
        $foundLabel = $formatter($found);

        $status = match (true) {
            $lostLabel === null || $foundLabel === null => self::UNKNOWN,
            mb_strtolower($lostLabel) === mb_strtolower($foundLabel) => self::MATCH,
            default => self::DIFFER,
        };

        return [
            'label' => $label,
            'lost' => $lostLabel ?? 'Sin dato',
            'found' => $foundLabel ?? 'Sin dato',
            'status' => $status,
            'note' => null,
        ];
    }

    private function petOf(mixed $petable): ?Pet
    {
        return $petable instanceof Pet ? $petable : null;
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * @return array<int, string>
     */
    private function colorsOf(?object $pet): array
    {
        if (! $pet instanceof Pet) {
            return [];
        }

        return array_values(array_filter([$pet->coat_color_1, $pet->coat_color_2, $pet->coat_color_3]));
    }

    private function species(?string $value): ?string
    {
        return match (Species::tryFrom((string) $value)) {
            Species::DOG => 'Perro',
            Species::CAT => 'Gato',
            default => null,
        };
    }

    private function gender(?string $value): ?string
    {
        return match (Gender::tryFrom((string) $value)) {
            Gender::MALE => 'Macho',
            Gender::FEMALE => 'Hembra',
            default => null,
        };
    }

    private function neutered(?string $value): ?string
    {
        return match (Neutered::tryFrom((string) $value)) {
            Neutered::YES => 'Sí',
            Neutered::NO => 'No',
            default => null,
        };
    }

    private function collar(?string $value): ?string
    {
        return match (Collar::tryFrom((string) $value)) {
            Collar::YES => 'Con collar',
            Collar::NO => 'Sin collar',
            default => null,
        };
    }

    private function size(mixed $value): ?string
    {
        return match ((int) $value) {
            1 => 'Mini / Toy',
            2 => 'Pequeño',
            3 => 'Mediano',
            4 => 'Grande',
            5 => 'Gigante',
            default => null,
        };
    }

    private function coatLength(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ((int) $value) {
            0 => 'Sin pelo',
            1 => 'Pelo corto',
            2 => 'Pelo medio',
            3 => 'Pelo largo',
            default => null,
        };
    }

    private function tail(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ((int) $value) {
            0 => 'Sin cola',
            1 => 'Con cola',
            default => null,
        };
    }
}
