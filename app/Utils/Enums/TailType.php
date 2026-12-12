<?php

namespace App\Utils\Enums;

/**
 * The shape of the tail, as a document describes it.
 *
 * The `tail_length` flag on the pet stays as it is — the search filters and the
 * comparison table read it as "has a tail or does not". This says which tail.
 */
enum TailType: string
{
    case Larga = 'L';
    case Media = 'M';
    case Corta = 'C';
    case Enroscada = 'E';
    case Cortada = 'X';
    case Munon = 'U';
    case SinCola = 'N';

    public function label(): string
    {
        return match ($this) {
            self::Larga => 'Larga',
            self::Media => 'Media',
            self::Corta => 'Corta',
            self::Enroscada => 'Enroscada',
            self::Cortada => 'Cortada (amputada)',
            self::Munon => 'Muñón',
            self::SinCola => 'Sin cola (de nacimiento)',
        };
    }

    /**
     * Whether an animal with this tail counts as having one, for the flag the
     * matching algorithm already reads.
     */
    public function hasTail(): bool
    {
        return match ($this) {
            self::Cortada, self::Munon, self::SinCola => false,
            default => true,
        };
    }
}
