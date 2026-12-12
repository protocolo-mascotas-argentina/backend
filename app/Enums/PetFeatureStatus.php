<?php

namespace App\Enums;

/**
 * Review state of a distinctive feature. Suggested rows are the AI's and get
 * replaced by the next run; confirmed rows are staff-owned and never touched;
 * rejected rows stay so the next run is told not to repeat them.
 */
enum PetFeatureStatus: string
{
    case Suggested = 'sugerida';
    case Confirmed = 'confirmada';
    case Rejected = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Suggested => 'Sugerida por IA',
            self::Confirmed => 'Confirmada',
            self::Rejected => 'Rechazada',
        };
    }

    public function isSearchable(): bool
    {
        return $this !== self::Rejected;
    }
}
