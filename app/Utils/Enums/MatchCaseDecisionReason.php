<?php

namespace App\Utils\Enums;

/**
 * Why a family discarded a coincidence. Beyond closing the case, this is the
 * signal used to tune the comparison thresholds.
 */
enum MatchCaseDecisionReason: string
{
    case NotMyPet = 'not_my_pet';
    case DifferentTraits = 'different_species_or_breed';
    case AlreadyResolved = 'already_resolved';
    case Duplicate = 'duplicate';
    case NoResponse = 'no_response';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NotMyPet => 'No es mi mascota',
            self::DifferentTraits => 'Las características no coinciden',
            self::AlreadyResolved => 'Mi caso ya se resolvió',
            self::Duplicate => 'Es la misma publicación repetida',
            self::NoResponse => 'No hubo respuesta de la otra parte',
            self::Other => 'Otro motivo',
        };
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
