<?php

namespace App\Utils\Enums;

enum LinkStatus: string
{
    case SAFE = 'S';
    case UNVERIFIED = 'U';
    case UNSAFE = 'X';
    case FLAGGED = 'F';

    public function isSafe(): bool
    {
        return $this === self::SAFE;
    }

    public function isUnverified(): bool
    {
        return $this === self::UNVERIFIED;
    }

    public function isUnsafe(): bool
    {
        return $this === self::UNSAFE;
    }

    public function isFlagged(): bool
    {
        return $this === self::FLAGGED;
    }

    /**
     * Whether the link may be offered to a visitor at all, even behind the
     * outbound gateway.
     */
    public function isFollowable(): bool
    {
        return $this === self::SAFE;
    }

    public function label(): string
    {
        return match ($this) {
            self::SAFE => 'Verificado',
            self::UNVERIFIED => 'Sin verificar',
            self::UNSAFE => 'Rechazado',
            self::FLAGGED => 'Reportado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SAFE => 'dui-badge-success',
            self::UNVERIFIED => 'dui-badge-warning',
            self::UNSAFE => 'dui-badge-error',
            self::FLAGGED => 'dui-badge-error',
        };
    }
}
