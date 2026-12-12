<?php

namespace App\Services\SocialLeads;

use RuntimeException;

/**
 * A social post that could not be attached to a case, for a reason the person
 * can read.
 */
class SocialLeadRefused extends RuntimeException
{
    public const INVALID_URL = 'invalid_url';

    public const CLOSED_CASE = 'closed_case';

    public const NOT_IN_RESULTS = 'not_in_results';

    public const DAILY_CAP = 'daily_cap';

    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function invalidUrl(): self
    {
        return new self(self::INVALID_URL, 'Solo podemos guardar enlaces a publicaciones de Facebook o Instagram.');
    }

    public static function closedCase(): self
    {
        return new self(self::CLOSED_CASE, 'Esta publicación de Misión Mascota ya no está activa o no la gestiona una familia.');
    }

    public static function notInResults(): self
    {
        return new self(self::NOT_IN_RESULTS, 'Esta mascota no apareció en tus búsquedas, así que no podemos asociarla.');
    }

    public static function dailyCap(int $cap): self
    {
        return new self(self::DAILY_CAP, "Ya mandaste {$cap} publicaciones para revisar hoy. Mañana podés seguir.");
    }
}
