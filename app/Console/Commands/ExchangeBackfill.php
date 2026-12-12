<?php

namespace App\Console\Commands;

use App\Enums\PetPostKind;
use App\Services\Exchange\ExchangeChangeRecorder;
use Illuminate\Console\Command;

/**
 * Seeds the MEIDAM-AR changes feed with every shareable post in the window.
 * Run once when the exchange is switched on; from then on saving a post keeps
 * the feed current. Running it again only moves cases to the end of the feed.
 */
class ExchangeBackfill extends Command
{
    protected $signature = 'app:exchange-backfill';

    protected $description = 'Record every shareable post in the MEIDAM-AR Intercambio changes feed';

    public function handle(ExchangeChangeRecorder $recorder): int
    {
        if (! config('biz.exchange.enabled')) {
            $this->error('El intercambio está apagado (BIZ_EXCHANGE_ENABLED). No se registró nada.');

            return self::FAILURE;
        }

        $recorded = 0;

        foreach (PetPostKind::cases() as $kind) {
            $kind->modelClass()::query()
                ->sharedWithPartners()
                ->where('updated_at', '>=', now()->subDays((int) config('biz.exchange.window_days')))
                ->with(['petable', 'location'])
                ->chunkById(200, function ($posts) use ($recorder, &$recorded): void {
                    foreach ($posts as $post) {
                        $recorder->record($post);
                        $recorded++;
                    }
                });
        }

        $this->info("Casos registrados: {$recorded}.");

        return self::SUCCESS;
    }
}
