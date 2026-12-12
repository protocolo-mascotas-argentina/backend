<?php

namespace App\Enums;

/**
 * Rough trust standing of an account. It is a single ladder: each person shows
 * at most one paw, in a medal colour. Restricted is never shown to the public,
 * only to staff and to the person themselves.
 */
enum ReputationLevel: string
{
    case Restricted = 'restricted';
    case Neutral = 'neutral';
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';

    public function rank(): int
    {
        return match ($this) {
            self::Restricted => 0,
            self::Neutral => 1,
            self::Bronze => 2,
            self::Silver => 3,
            self::Gold => 4,
        };
    }

    public function isAbove(self $other): bool
    {
        return $this->rank() > $other->rank();
    }

    public function title(): string
    {
        return match ($this) {
            self::Restricted => 'Con restricciones',
            self::Neutral => 'Sin historial todavía',
            self::Bronze => 'Ya colaboró',
            self::Silver => 'Colaboración confirmada',
            self::Gold => 'Lo vimos en persona',
        };
    }

    /**
     * One line for the badge popover: what earned it, never a promise about
     * the person.
     */
    public function explanation(): string
    {
        return match ($this) {
            self::Restricted => 'La cuenta tiene restricciones mientras el equipo revisa su actividad.',
            self::Neutral => 'Todavía no tiene colaboraciones registradas.',
            self::Bronze => 'Ya dio una mano en la comunidad: avisos, avistajes o votos.',
            self::Silver => 'Su colaboración fue confirmada por otras personas o por el equipo.',
            self::Gold => 'Colaboración confirmada y además el equipo la conoció en persona.',
        };
    }

    /**
     * Whether strangers see a badge for this level.
     */
    public function isPublic(): bool
    {
        return in_array($this, [self::Bronze, self::Silver, self::Gold], true);
    }
}
