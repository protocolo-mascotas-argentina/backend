<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Web Push: a copy of the bell sent to the person's phone or computer.
 */
class PushSettings extends Settings
{
    /**
     * Off at deploy; staff (permission system) can subscribe and receive while it's off.
     */
    public bool $enabled;

    /**
     * Pushes a person receives per hour; past it the bell still gets everything.
     */
    public int $hourlyCap;

    public static function group(): string
    {
        return 'push';
    }
}
