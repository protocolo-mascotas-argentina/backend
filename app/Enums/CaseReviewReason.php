<?php

namespace App\Enums;

/**
 * Why the engine ruled a post out for a lost case. A post may carry several;
 * every one is read from what each person loaded, which may well be wrong.
 */
enum CaseReviewReason: string
{
    case Species = 'species';
    case Sex = 'sex';
    case Dates = 'dates';
    case Radius = 'radius';
    /** No place on the map: the engine can never cross it by distance. */
    case Unplaced = 'unplaced';
    case Closed = 'closed';
    case Traits = 'traits';

    /**
     * Filters the engine queries with: a post failing any of them is never
     * scored at all.
     */
    public function isStrict(): bool
    {
        return $this !== self::Traits;
    }

    public function label(): string
    {
        return match ($this) {
            self::Species => 'Otra especie',
            self::Sex => 'Otro sexo',
            self::Dates => 'Fechas',
            self::Radius => 'Lejos',
            self::Unplaced => 'Sin ubicación',
            self::Closed => 'Ya cerrado',
            self::Traits => 'Rasgos distintos',
        };
    }
}
