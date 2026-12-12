<?php

namespace App\Utils\Enums;

enum PostStatus: string
{
    case ACTIVE = 'A';
    case ADOPTED = 'T';
    case DECEASED = 'D';
    case REUNITED = 'R';
    case EXPIRED = 'E';
    case DESISTED = 'I';
    case UNREACHABLE = 'U';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Activo',
            self::ADOPTED => 'Adoptado',
            self::DECEASED => 'Fallecido',
            self::REUNITED => 'Reunido',
            self::EXPIRED => 'Expirado',
            self::DESISTED => 'Desistido',
            self::UNREACHABLE => 'No contactable',
        };
    }

    /**
     * DaisyUI badge modifier used when rendering the status.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::ACTIVE => 'dui-badge-success',
            self::REUNITED => 'dui-badge-info',
            self::EXPIRED => 'dui-badge-warning',
            self::DECEASED => 'dui-badge-error',
            default => 'dui-badge-ghost',
        };
    }
}
