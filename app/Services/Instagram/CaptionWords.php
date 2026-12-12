<?php

namespace App\Services\Instagram;

use App\Enums\PetPostKind;

/**
 * The few words of a caption that change with the animal's gender. An animal
 * of unknown gender is spoken of in the masculine, as Spanish does.
 */
final class CaptionWords
{
    public function __construct(
        public readonly PetPostKind $kind,
        public readonly bool $female,
    ) {}

    /**
     * "este perro" / "esta perra" / "esta mascota".
     */
    public function this(string $noun): string
    {
        return ($this->female || $noun === 'mascota' ? 'esta ' : 'este ').$noun;
    }

    public function article(string $noun): string
    {
        return $this->female || $noun === 'mascota' ? 'una' : 'un';
    }

    public function object(): string
    {
        return $this->female ? 'la' : 'lo';
    }

    public function yours(): string
    {
        return $this->female ? 'tuya' : 'tuyo';
    }
}
