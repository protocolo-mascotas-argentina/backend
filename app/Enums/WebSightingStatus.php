<?php

namespace App\Enums;

enum WebSightingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de revisión',
            self::Confirmed => 'Confirmado',
            self::Rejected => 'Descartado',
        };
    }

    /**
     * daisyUI badge tone used to colour this status across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'dui-badge-warning',
            self::Confirmed => 'dui-badge-success',
            self::Rejected => 'dui-badge-ghost',
        };
    }
}
