<?php

namespace App\Utils\Enums;

enum FormType: string
{
    case LOST_DOG = 'LD';
    case FOUND_DOG = 'FD';
    case SEEN_DOG = 'SD';
    case REUNITED_DOG = 'RD';
    case LOST_CAT = 'LC';
    case FOUND_CAT = 'FC';
    case SEEN_CAT = 'SC';
    case REUNITED_CAT = 'RC';
    case REUNITED_PET = 'RP';
    case SEEN_PET = 'SP';
    case CREDENTIAL_DOG = 'CD';
    case CREDENTIAL_CAT = 'CC';

    public function label(): string
    {
        return match ($this) {
            self::LOST_DOG => 'Perro perdido',
            self::FOUND_DOG => 'Perro encontrado',
            self::SEEN_DOG => 'Perro avistado',
            self::REUNITED_DOG => 'Perro reunido',
            self::LOST_CAT => 'Gato perdido',
            self::FOUND_CAT => 'Gato encontrado',
            self::SEEN_CAT => 'Gato avistado',
            self::REUNITED_CAT => 'Gato reunido',
            self::REUNITED_PET => 'Mascota reunida',
            self::SEEN_PET => 'Mascota avistada',
            self::CREDENTIAL_DOG => 'Credencial de perro',
            self::CREDENTIAL_CAT => 'Credencial de gato',
        };
    }

    /**
     * The species this form is about, or null for the forms that cover any pet.
     */
    public function species(): ?Species
    {
        return match ($this) {
            self::LOST_DOG, self::FOUND_DOG, self::SEEN_DOG, self::REUNITED_DOG, self::CREDENTIAL_DOG => Species::DOG,
            self::LOST_CAT, self::FOUND_CAT, self::SEEN_CAT, self::REUNITED_CAT, self::CREDENTIAL_CAT => Species::CAT,
            self::REUNITED_PET, self::SEEN_PET => null,
        };
    }

    /**
     * The same form for the other species, so a submission filed under the
     * wrong one can be moved across. Null when there is no counterpart.
     */
    public function forSpecies(Species $species): ?self
    {
        if ($this->species() === null) {
            return null;
        }

        if ($this->species() === $species) {
            return $this;
        }

        return match ($this) {
            self::LOST_DOG => self::LOST_CAT,
            self::FOUND_DOG => self::FOUND_CAT,
            self::SEEN_DOG => self::SEEN_CAT,
            self::REUNITED_DOG => self::REUNITED_CAT,
            self::CREDENTIAL_DOG => self::CREDENTIAL_CAT,
            self::LOST_CAT => self::LOST_DOG,
            self::FOUND_CAT => self::FOUND_DOG,
            self::SEEN_CAT => self::SEEN_DOG,
            self::REUNITED_CAT => self::REUNITED_DOG,
            self::CREDENTIAL_CAT => self::CREDENTIAL_DOG,
            default => null,
        };
    }

    /**
     * daisyUI badge tone used to colour this form type across admin panels.
     */
    public function tone(): string
    {
        return match ($this) {
            self::LOST_DOG, self::LOST_CAT => 'error',
            self::FOUND_DOG, self::FOUND_CAT => 'success',
            self::SEEN_DOG, self::SEEN_CAT, self::SEEN_PET => 'info',
            self::REUNITED_DOG, self::REUNITED_CAT, self::REUNITED_PET => 'secondary',
            self::CREDENTIAL_DOG, self::CREDENTIAL_CAT => 'accent',
        };
    }
}
