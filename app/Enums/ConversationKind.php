<?php

namespace App\Enums;

enum ConversationKind: string
{
    /** Somebody writing to the family behind a pet post. */
    case Post = 'post';

    /** A member talking to the Misión Mascota team. */
    case Staff = 'staff';

    /** A one-way message left before the inbox had threads. Read-only. */
    case Legacy = 'legacy';

    public function label(): string
    {
        return match ($this) {
            self::Post => 'Publicación',
            self::Staff => 'Equipo',
            self::Legacy => 'Anterior',
        };
    }
}
