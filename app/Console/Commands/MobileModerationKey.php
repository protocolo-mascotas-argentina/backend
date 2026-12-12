<?php

namespace App\Console\Commands;

use App\Services\MobileApp\AppModerationKey;
use Illuminate\Console\Command;

/**
 * Makes a new operational key for phone moderation, or shows the one in use.
 * Its certificate is signed offline with the root key, never on the server:
 * mm-mobile `node scripts/moderation-root.mjs sign <root file> <public key> <days>`.
 */
class MobileModerationKey extends Command
{
    protected $signature = 'app:mobile-moderation-key {--new : Make a new operational key}';

    protected $description = 'Clave operativa de moderación de la app: muestra la actual o crea una nueva';

    public function handle(AppModerationKey $key): int
    {
        if ($this->option('new')) {
            $made = AppModerationKey::generate();
            $this->line('MOBILE_APP_MODERATION_KEY='.$made['seed']);
            $this->newLine();
            $this->info('Clave pública: '.$made['public']);
            $this->line('Firmá su certificado con la clave raíz, fuera del servidor (repo de la app):');
            $this->line('  node scripts/moderation-root.mjs sign <archivo-raiz.json> '.$made['public'].' 365');
            $this->line('y poné lo que imprime en MOBILE_APP_MODERATION_CERT. Guardá la semilla como secreto.');

            return self::SUCCESS;
        }

        $cert = $key->cert();
        $this->line('Configurada: '.($key->usable() ? 'sí' : 'no'));
        if ($cert !== null) {
            $this->line('Certificado: '.date('Y-m-d', intdiv($cert['from'], 1000)).' a '.date('Y-m-d', intdiv($cert['until'], 1000)));
        }
        try {
            $this->line('Clave pública: '.$key->publicKey());
        } catch (\RuntimeException) {
            $this->line('Sin clave. Creá una con --new.');
        }

        return self::SUCCESS;
    }
}
