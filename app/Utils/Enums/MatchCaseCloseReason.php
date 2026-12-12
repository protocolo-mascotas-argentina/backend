<?php

namespace App\Utils\Enums;

enum MatchCaseCloseReason: string
{
    case Discarded = 'discarded';
    case Reunited = 'reunited';
    case Expired = 'expired';
    case PostTerminated = 'post_terminated';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Discarded => 'Descartada por una de las partes',
            self::Reunited => 'Terminó en reencuentro',
            self::Expired => 'Venció sin respuesta',
            self::PostTerminated => 'Una publicación dejó de estar activa',
            self::Cancelled => 'Cancelada por un moderador',
        };
    }
}
