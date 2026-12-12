<?php

namespace App\Enums;

/**
 * What a family answered about one pair of a review list. A discard from the
 * family that owns the post settles the pair for good; two confirmations from
 * both sides of a lost↔found pair open the coincidence process.
 */
enum ReviewListDecision: string
{
    case Confirm = 'confirm';
    case Unsure = 'unsure';
    case Discard = 'discard';

    public function label(): string
    {
        return match ($this) {
            self::Confirm => 'Es la misma mascota',
            self::Unsure => 'Tengo dudas',
            self::Discard => 'No es la misma',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Confirm => 'dui-badge-success',
            self::Unsure => 'dui-badge-warning',
            self::Discard => 'dui-badge-error',
        };
    }

    public function requiresReason(): bool
    {
        return $this === self::Discard;
    }
}
