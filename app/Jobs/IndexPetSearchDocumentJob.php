<?php

namespace App\Jobs;

use App\Actions\IndexPetSearchDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Refreshes one pet's "Búsqueda rápida" document after its post changed.
 * Unique per pet, so the burst of saves a form submission or a moderator edit
 * produces collapses into one run.
 */
class IndexPetSearchDocumentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public int $uniqueFor = 300;

    public function __construct(public int $petId)
    {
        $this->onQueue((string) config('biz.quick_search.queue', 'default'));
    }

    public function uniqueId(): string
    {
        return (string) $this->petId;
    }

    public function handle(IndexPetSearchDocument $indexer): void
    {
        $indexer->execute($this->petId);
    }
}
