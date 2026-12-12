<?php

namespace App\Enums;

/**
 * Where a platform stands in MEIDAM-AR Intercambio.
 *
 * - {@see self::Pending}: asked for access; a person on our team has to approve it.
 * - {@see self::Active}: its keys work.
 * - {@see self::Paused}: keys kept but refused, while something is looked into.
 * - {@see self::Revoked}: keys deleted; asking again starts over.
 */
enum ExchangePartnerStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Paused = 'paused';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Active => 'Activa',
            self::Paused => 'Pausada',
            self::Revoked => 'Revocada',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
            self::Active => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
            self::Paused => 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
            self::Revoked => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200',
        };
    }
}
