<?php

namespace App\Services\QuickSearch;

use App\Utils\Animals\AnimalConfig;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\EarType;
use App\Utils\Enums\Species;
use App\Utils\Enums\TailType;

/**
 * The Spanish words "Búsqueda rápida" uses for the coded pet traits, shared by
 * the indexed documents, the parser prompt and the result chips so the three
 * speak the same language.
 */
class QuickSearchVocabulary
{
    public function __construct(private AnimalConfig $animalConfig) {}

    public function species(?string $value): ?string
    {
        return match ($value) {
            Species::DOG->value => 'perro',
            Species::CAT->value => 'gato',
            default => null,
        };
    }

    public function gender(?string $value): ?string
    {
        return match ($value) {
            'M' => 'macho',
            'F' => 'hembra',
            default => null,
        };
    }

    public function size(mixed $value): ?string
    {
        return match ((int) $value) {
            1 => 'porte mini',
            2 => 'porte pequeño',
            3 => 'porte mediano',
            4 => 'porte grande',
            5 => 'porte gigante',
            default => null,
        };
    }

    public function coatLength(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ((int) $value) {
            0 => 'sin pelo',
            1 => 'pelo corto',
            2 => 'pelo medio',
            3 => 'pelo largo',
            default => null,
        };
    }

    public function color(?string $hex): ?string
    {
        if ($hex === null || $hex === '') {
            return null;
        }

        $label = config('biz.color_labels')[strtoupper($hex)] ?? null;

        return $label === null ? null : mb_strtolower($label);
    }

    /**
     * Tags are stored as slugs ("barbilla-blanca"); people write words.
     */
    public function tag(string $name): string
    {
        return trim((string) preg_replace('/[\s_-]+/u', ' ', mb_strtolower($name)));
    }

    public function ears(?EarType $ears): ?string
    {
        return match ($ears) {
            EarType::Erguidas => 'orejas erguidas (paradas, en punta)',
            EarType::Caidas => 'orejas caídas',
            EarType::Semierguidas => 'orejas semierguidas (quebradas)',
            EarType::Cortadas => 'orejas cortadas',
            EarType::Peludas => 'orejas muy peludas, con flecos',
            null => null,
        };
    }

    /**
     * Two different eye colours are heterochromia, one of the most telling
     * marks there is, so it is named outright.
     */
    public function eyes(?string $first, ?string $second): ?string
    {
        $colors = array_values(array_unique(array_filter([$this->color($first), $this->color($second)])));

        return match (count($colors)) {
            0 => null,
            1 => 'ojos '.$colors[0],
            default => 'ojos de distinto color (heterocromia, un ojo de cada color): '.implode(' y ', $colors),
        };
    }

    public function coatPattern(?CoatPattern $pattern): ?string
    {
        return $pattern === null ? null : 'pelaje '.mb_strtolower($pattern->label());
    }

    public function tail(?TailType $tail): ?string
    {
        return $tail === null ? null : 'cola '.mb_strtolower($tail->label());
    }

    /**
     * Collar colours the platform records, hex => label.
     *
     * @return array<string, string>
     */
    public function collarPalette(): array
    {
        $palette = [];

        foreach ((array) config('biz.colors.collar', []) as $color) {
            $hex = strtoupper((string) $color);
            $palette[$hex] = config('biz.color_labels')[$hex] ?? $hex;
        }

        return $palette;
    }

    /**
     * Coat colours the platform records, hex => label, for one species or both.
     *
     * @return array<string, string>
     */
    public function coatPalette(?string $species = null): array
    {
        $colors = match (Species::tryFrom((string) $species)) {
            Species::DOG => $this->animalConfig->get('dogs', 'colors.coat', []),
            Species::CAT => $this->animalConfig->get('cats', 'colors.coat', []),
            default => $this->animalConfig->getCombinedConfig('colors.coat', []),
        };

        $palette = [];

        foreach ((array) $colors as $color) {
            $hex = strtoupper((string) $color);
            $palette[$hex] = config('biz.color_labels')[$hex] ?? $hex;
        }

        return $palette;
    }
}
