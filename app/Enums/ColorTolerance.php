<?php

namespace App\Enums;

/**
 * How far a pet's coat colour may sit from the searched colour and still count
 * as a match, as a CIE76 Delta E distance.
 *
 * Secondary and tertiary colours are always judged more loosely than the
 * primary one: a reporter is confident about the coat that covers most of the
 * animal and much less about the patch on its chest.
 */
enum ColorTolerance: string
{
    case Strict = 'strict';
    case Medium = 'medium';
    case Loose = 'loose';

    /**
     * Extra slack granted to every colour past the primary one.
     */
    private const SECONDARY_SLACK = 20.0;

    public static function fromRequest(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Medium;
    }

    /**
     * @param  int  $slot  1 for the primary coat colour, 2 and 3 for the rest.
     */
    public function distanceFor(int $slot): float
    {
        $base = match ($this) {
            self::Strict => 20.0,
            self::Medium => 70.0,
            self::Loose => 80.0,
        };

        return $slot <= 1 ? $base : $base + self::SECONDARY_SLACK;
    }

    public function label(): string
    {
        return match ($this) {
            self::Strict => 'Estricto',
            self::Medium => 'Normal',
            self::Loose => 'Amplio',
        };
    }
}
