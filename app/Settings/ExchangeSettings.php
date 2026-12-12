<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * MEIDAM-AR Intercambio switches staff flip from /admin/sistema/intercambio.
 * The protocol itself stays behind `biz.exchange.enabled`.
 */
class ExchangeSettings extends Settings
{
    /**
     * Whether partners may push found cases (POST /meidam/v1/cases). Off at
     * deploy: even a key carrying cases:write is refused until staff turn it on.
     */
    public bool $inboundEnabled;

    /**
     * Held cases waiting for review that ring Telegram.
     */
    public int $backlogAlert;

    public static function group(): string
    {
        return 'exchange';
    }
}
