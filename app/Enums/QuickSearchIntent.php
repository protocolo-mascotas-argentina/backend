<?php

namespace App\Enums;

/**
 * What the person typing a "Búsqueda rápida" went through, which decides the
 * kind of post that can answer them: a family that lost their pet wants the
 * found and seen posts; someone holding or spotting an animal wants the lost
 * ones.
 */
enum QuickSearchIntent: string
{
    case Lost = 'lost';
    case Found = 'found';
    case Seen = 'seen';

    /**
     * @return array<int, PetPostKind>
     */
    public function searchedKinds(): array
    {
        return match ($this) {
            self::Lost => [PetPostKind::Found, PetPostKind::Seen],
            self::Found, self::Seen => [PetPostKind::Lost],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Lost => 'Perdí una mascota',
            self::Found => 'Encontré una mascota',
            self::Seen => 'Vi una mascota',
        };
    }
}
