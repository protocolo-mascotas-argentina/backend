<?php

namespace App\Utils\Enums;

/**
 * Lifecycle of an issued IDM. Grace is the thirty days after expiry where the
 * card still renders, stamped "vencido", so nobody is cut off mid renewal.
 */
enum CredentialStatus: string
{
    case Active = 'A';
    case Grace = 'G';
    case Expired = 'E';
    case Revoked = 'R';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Vigente',
            self::Grace => 'Vencida (en gracia)',
            self::Expired => 'Vencida',
            self::Revoked => 'Anulada',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'dui-badge-success',
            self::Grace => 'dui-badge-warning',
            self::Expired => 'dui-badge-error',
            self::Revoked => 'dui-badge-ghost',
        };
    }

    /**
     * Whether the pet's data may still be shown for a card in this state.
     */
    public function showsPetData(): bool
    {
        return $this === self::Active || $this === self::Grace;
    }
}
