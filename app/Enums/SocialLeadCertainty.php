<?php

namespace App\Enums;

/**
 * How sure the person who attached a social post to a case is.
 */
enum SocialLeadCertainty: string
{
    case Maybe = 'puede_ser';
    case Likely = 'muy_parecido';

    public function label(): string
    {
        return match ($this) {
            self::Maybe => 'Puede ser',
            self::Likely => 'Muy parecido',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Maybe => 1,
            self::Likely => 2,
        };
    }

    public function max(self $other): self
    {
        return $other->rank() > $this->rank() ? $other : $this;
    }
}
