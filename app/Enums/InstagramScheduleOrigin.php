<?php

namespace App\Enums;

/**
 * Who put a case in the Instagram posting queue when it was not staff
 * (staff rows leave the origin empty).
 */
enum InstagramScheduleOrigin: string
{
    /**
     * A found case queued by itself shortly after it was published, at its
     * own time and ahead of everything else.
     */
    case AutoFound = 'auto_found';

    /**
     * A lost case queued by itself at the end of the queue once its family
     * lit a velita or someone gave it apoyo solidario.
     */
    case AutoLost = 'auto_lost';

    public function label(): string
    {
        return match ($this) {
            self::AutoFound => 'automático · encontrado',
            self::AutoLost => 'automático · perdido',
        };
    }
}
