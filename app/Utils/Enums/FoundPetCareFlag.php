<?php

namespace App\Utils\Enums;

/**
 * Extra needs a pet in tránsito can carry while its post stays ACTIVE.
 *
 * These are not post statuses: the family may still show up, so the post keeps
 * running and being matched. The flags say what the person holding the pet
 * needs from the community meanwhile.
 */
enum FoundPetCareFlag: string
{
    case Adoption = 'adoption';
    case Transit = 'transit';

    public function label(): string
    {
        return match ($this) {
            self::Adoption => 'En adopción',
            self::Transit => 'Se busca nuevo tránsito',
        };
    }

    /**
     * Column on `found_pets` holding the moment the flag was raised.
     */
    public function timestampColumn(): string
    {
        return match ($this) {
            self::Adoption => 'adoption_flagged_at',
            self::Transit => 'transit_flagged_at',
        };
    }

    /**
     * Column holding the public note, when the flag takes one.
     */
    public function reasonColumn(): ?string
    {
        return match ($this) {
            self::Adoption => null,
            self::Transit => 'transit_reason',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Adoption => '🏠',
            self::Transit => '🛟',
        };
    }

    /**
     * Headline used on the pet profile alert.
     */
    public function alertTitle(): string
    {
        return match ($this) {
            self::Adoption => '🏠 En adopción',
            self::Transit => '🛟 Se busca nuevo tránsito',
        };
    }

    /**
     * Alert style key registered in the pet alert component.
     */
    public function alertType(): string
    {
        return match ($this) {
            self::Adoption => 'adoption',
            self::Transit => 'transit',
        };
    }

    /**
     * Activity log line written when the flag is raised or lowered.
     */
    public function activityDescription(bool $raised): string
    {
        return match ($this) {
            self::Adoption => $raised ? 'marcó la mascota en adopción' : 'quitó la marca de adopción',
            self::Transit => $raised ? 'pidió un nuevo tránsito' : 'quitó el pedido de nuevo tránsito',
        };
    }
}
