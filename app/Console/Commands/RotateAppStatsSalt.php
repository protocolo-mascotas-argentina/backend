<?php

namespace App\Console\Commands;

use App\Settings\MobileAppSettings;
use Illuminate\Console\Command;

/**
 * A new salt for the app's hashed case IDs each year (mm-mobile
 * docs/stats.md), so a case's spread can be followed within a year but not
 * linked across years. Last year's name is still taken during January.
 */
class RotateAppStatsSalt extends Command
{
    protected $signature = 'app:rotate-app-stats-salt {--force : Rotar aunque ya sea la sal de este año}';

    protected $description = 'Cambia la sal anual de las estadísticas de la app';

    public function handle(MobileAppSettings $settings): int
    {
        $year = (string) now()->year;
        if ($settings->statsSaltId === $year && ! $this->option('force')) {
            $this->info('La sal ya es la de '.$year.'.');

            return self::SUCCESS;
        }

        $settings->statsPreviousSaltId = $settings->statsSaltId;
        $settings->statsSalt = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $settings->statsSaltId = $year;
        $settings->save();
        $this->info('Sal nueva: '.$year.'.');

        return self::SUCCESS;
    }
}
