<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Who sees "Búsqueda rápida" and how its ranking weighs each signal. Weights
 * are relative: a signal a result has no data for (no photo uploaded, no
 * place given) is left out and the rest share its weight.
 */
class QuickSearchSettings extends Settings
{
    public const AUDIENCE_STAFF = 'staff';

    public const AUDIENCE_VERIFIED = 'verified';

    /**
     * `staff` keeps the beta to accounts with the `system` permission;
     * `verified` opens it to every verified account.
     */
    public string $audience;

    public int $weightAttributes;

    public int $weightText;

    public int $weightDistance;

    public int $weightRecency;

    public int $weightPhoto;

    /**
     * Lift-only: a matching collar or id tag adds, a missing one never subtracts.
     */
    public int $weightAccessories;

    public static function group(): string
    {
        return 'quick_search';
    }

    /**
     * @return array{attributes: int, text: int, distance: int, recency: int, photo: int, accessories: int}
     */
    public function weights(): array
    {
        return [
            'attributes' => $this->weightAttributes,
            'text' => $this->weightText,
            'distance' => $this->weightDistance,
            'recency' => $this->weightRecency,
            'photo' => $this->weightPhoto,
            'accessories' => $this->weightAccessories,
        ];
    }
}
