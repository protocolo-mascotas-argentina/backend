<?php

namespace App\Utils\Enums;

/**
 * How long an IDM is valid for. Every new or renewed card is Annual;
 * ThreeYear, FiveYear and Legacy are kept so cards issued under them still
 * cast.
 */
enum CredentialPlan: string
{
    case Annual = '1y';
    case ThreeYear = '3y';
    case FiveYear = '5y';
    case Legacy = 'legacy';

    public function label(): string
    {
        return match ($this) {
            self::Annual => '1 año',
            self::ThreeYear => '3 años',
            self::FiveYear => '5 años',
            self::Legacy => 'Lanzamiento (10 años)',
        };
    }

    public function years(): int
    {
        return match ($this) {
            self::Annual => 1,
            self::ThreeYear => 3,
            self::FiveYear => 5,
            self::Legacy => 10,
        };
    }
}
