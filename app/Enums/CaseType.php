<?php

namespace App\Enums;

enum CaseType: string
{
    case Lost = 'lost';
    case Found = 'found';
    case Seen = 'seen';
    case Credential = 'credential';

    public function label(): string
    {
        return match ($this) {
            self::Lost => 'Perdido',
            self::Found => 'Encontrado',
            self::Seen => 'Avistado',
            self::Credential => 'IDM',
        };
    }

    public function whatsappToken(): string
    {
        return match ($this) {
            self::Lost => 'PERDIDO',
            self::Found => 'ENCONTRADO',
            self::Seen => 'AVISTADO',
            self::Credential => 'IDM',
        };
    }

    /**
     * daisyUI badge tone used to colour this case type across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Lost => 'dui-badge-error',
            self::Found => 'dui-badge-success',
            self::Seen => 'dui-badge-info',
            self::Credential => 'dui-badge-accent',
        };
    }
}
