<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * How long access to the calco print files lasts and how much of it a person
 * gets. Kept at runtime so it can be retuned without a deploy.
 */
class CalcoSettings extends Settings
{
    /**
     * Days an approved request lets the person generate packages.
     */
    public int $approvalDays;

    /**
     * Days a generated package can be downloaded before its file is purged.
     */
    public int $packageDays;

    /**
     * Packages one person may generate per calendar month.
     */
    public int $monthlyPackages;

    public static function group(): string
    {
        return 'calcos';
    }
}
