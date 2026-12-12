<?php

namespace App\Services\QuickSearch;

use RuntimeException;

/**
 * A Buscador search that could not start because an allowance is used up.
 */
class QuickSearchRefused extends RuntimeException
{
    public const DAILY_LIMIT = 'daily_limit';

    public const PHOTO_LIMIT = 'photo_limit';

    public function __construct(public readonly string $reason, public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function dailyLimit(int $limit): self
    {
        return new self(self::DAILY_LIMIT, 'q', "Ya usaste tus {$limit} búsquedas de hoy. Mañana tenés más; mientras tanto podés volver a abrir las anteriores.");
    }

    /**
     * The same refusal, told after the browser extension's free credits for
     * the day were spent too.
     */
    public function afterFreeCredits(int $daily): self
    {
        return new self($this->reason, $this->field, "Ya usaste los {$daily} créditos gratis de hoy de la extensión. ".$this->getMessage());
    }

    public static function photoLimit(): self
    {
        return new self(self::PHOTO_LIMIT, 'photo', 'Ya usaste tus búsquedas con foto de este mes. Podés buscar solo con texto.');
    }
}
