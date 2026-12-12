<?php

namespace App\Enums;

/**
 * Why an account says it joined, asked on the "contanos sobre vos" wall. A
 * person can pick several. Declaration order is the priority of the next step
 * offered after answering.
 */
enum UserIntent: string
{
    case LostPet = 'lost_pet';
    case FoundPet = 'found_pet';
    case SeenPet = 'seen_pet';
    case Help = 'help';
    case Spread = 'spread';
    case Adopt = 'adopt';
    case Curious = 'curious';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::LostPet => 'Perdí mi mascota y todavía no la publiqué',
            self::FoundPet => 'Encontré una mascota o la tengo en tránsito',
            self::SeenPet => 'Vi una mascota suelta',
            self::Help => 'Quiero ayudar a buscar',
            self::Spread => 'Quiero difundir casos',
            self::Adopt => 'Busco adoptar',
            self::Curious => 'Solo curiosidad',
            self::Other => 'Otro motivo',
        };
    }

    /**
     * Intents that mean there is a case waiting to be posted: only these are
     * offered the manual follow-up email.
     */
    public function hasPendingCase(): bool
    {
        return in_array($this, [self::LostPet, self::FoundPet], true);
    }
}
