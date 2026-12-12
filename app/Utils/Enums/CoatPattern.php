<?php

namespace App\Utils\Enums;

/**
 * How the colours are laid out on the coat. Two dogs of identical colours can
 * look nothing alike, and this is the difference.
 */
enum CoatPattern: string
{
    case Solido = 'S';
    case Bicolor = 'B';
    case Tricolor = 'T';
    case Atigrado = 'A';
    case Manchado = 'M';
    case Moteado = 'P';
    case Carey = 'C';
    case Siames = 'I';

    public function label(): string
    {
        return match ($this) {
            self::Solido => 'Sólido (un solo color)',
            self::Bicolor => 'Bicolor',
            self::Tricolor => 'Tricolor',
            self::Atigrado => 'Atigrado / brindle',
            self::Manchado => 'Manchado',
            self::Moteado => 'Moteado / ruano',
            self::Carey => 'Carey',
            self::Siames => 'Siamés (puntos)',
        };
    }
}
