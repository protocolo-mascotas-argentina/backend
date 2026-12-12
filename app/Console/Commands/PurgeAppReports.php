<?php

namespace App\Console\Commands;

use App\Services\MobileApp\AppModeration;
use Illuminate\Console\Command;

/**
 * Empties the case and photos of phone-app reports reviewed more than 30 days ago.
 */
class PurgeAppReports extends Command
{
    protected $signature = 'app:purge-app-reports';

    protected $description = 'Borra el contenido y las fotos de las denuncias de la app revisadas hace más de 30 días';

    public function handle(AppModeration $moderation): int
    {
        $this->info($moderation->purge().' denuncias vaciadas.');

        return self::SUCCESS;
    }
}
