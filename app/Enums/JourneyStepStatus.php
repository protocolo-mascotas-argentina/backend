<?php

namespace App\Enums;

/**
 * Where one step of the journey stands for a case. Skipped is the family's own
 * "no aplica" and must survive a rebuild of the journey; snoozed only hides the
 * step until its date passes.
 */
enum JourneyStepStatus: string
{
    case Pending = 'P';
    case Done = 'D';
    case Skipped = 'S';
    case Snoozed = 'Z';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Done => 'Hecho',
            self::Skipped => 'No aplica',
            self::Snoozed => 'Para más adelante',
        };
    }
}
