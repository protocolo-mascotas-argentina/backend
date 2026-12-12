<?php

namespace App\Utils\Enums;

use App\Models\User;

enum SightseeingVisibility: string
{
    case Public = 'P';
    case Auth = 'A';
    case Admin = 'X';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Público',
            self::Auth => 'Solo registrados',
            self::Admin => 'Solo administradores',
        };
    }

    /**
     * daisyUI badge tone used to colour this visibility across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Public => 'dui-badge-success',
            self::Auth => 'dui-badge-info',
            self::Admin => 'dui-badge-error',
        };
    }

    public function isVisibleTo(?User $user): bool
    {
        return match ($this) {
            self::Public => true,
            self::Auth => $user !== null,
            self::Admin => $user?->can('manage posts') ?? false,
        };
    }
}
