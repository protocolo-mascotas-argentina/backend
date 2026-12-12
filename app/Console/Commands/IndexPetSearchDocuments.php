<?php

namespace App\Console\Commands;

use App\Actions\IndexPetSearchDocument;
use App\Enums\PetPostKind;
use App\Jobs\IndexPetSearchDocumentJob;
use App\Models\Pet;
use App\Models\PetSearchDocument;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

/**
 * Nightly safety net for the "Búsqueda rápida" index: refreshes the document
 * of every searchable post and drops the ones whose post stopped being
 * searchable. Cheap to run every day: unchanged text is never re-embedded and
 * unchanged descriptions never go back through the model.
 */
class IndexPetSearchDocuments extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:index-pet-search-documents
        {--pet= : Index a single pet by id}
        {--limit= : Stop after this many pets}
        {--queue : Dispatch one job per pet instead of indexing inline}';

    /**
     * @var string
     */
    protected $description = 'Rebuild the quick search documents of every searchable post';

    public function handle(IndexPetSearchDocument $indexer): int
    {
        if (! config('biz.quick_search.enabled')) {
            $this->warn('La búsqueda rápida está apagada (QUICK_SEARCH_ENABLED).');

            return self::SUCCESS;
        }

        if ($this->option('pet') !== null) {
            $document = $indexer->execute((int) $this->option('pet'));
            $this->info($document === null ? 'La mascota no es buscable; documento eliminado.' : 'Documento actualizado.');

            return self::SUCCESS;
        }

        $petIds = $this->searchablePetIds();
        $limit = $this->option('limit') !== null ? max(1, (int) $this->option('limit')) : null;
        $indexed = 0;

        foreach ($petIds as $petId) {
            if ($limit !== null && $indexed >= $limit) {
                break;
            }

            $this->option('queue')
                ? IndexPetSearchDocumentJob::dispatch($petId)
                : $indexer->execute($petId);

            $indexed++;
        }

        $removed = 0;

        if ($limit === null) {
            $searchable = array_flip($petIds);

            PetSearchDocument::query()
                ->select(['id', 'pet_id'])
                ->lazyById()
                ->each(function (PetSearchDocument $document) use ($searchable, &$removed): void {
                    if (! isset($searchable[$document->pet_id])) {
                        $document->delete();
                        $removed++;
                    }
                });
        }

        $this->info("Indexed {$indexed} pets, removed {$removed} stale documents.");

        return self::SUCCESS;
    }

    /**
     * Pets with an active post, or an expired one still inside the window.
     *
     * @return array<int, int>
     */
    private function searchablePetIds(): array
    {
        $cutoff = now()->subDays((int) config('biz.quick_search.expired_window_days', 90));
        $ids = [];

        foreach (PetPostKind::cases() as $kind) {
            $model = $kind->modelClass();
            $hasExpiry = $kind !== PetPostKind::Seen;

            $model::query()
                ->where('petable_type', (new Pet)->getMorphClass())
                ->whereNotNull('petable_id')
                ->where(fn ($query) => $query
                    ->where('status', PostStatus::ACTIVE->value)
                    ->orWhere(fn ($expired) => $expired
                        ->where('status', PostStatus::EXPIRED->value)
                        ->where($hasExpiry ? 'expires_at' : 'updated_at', '>=', $cutoff)))
                ->pluck('petable_id')
                ->each(function ($petId) use (&$ids): void {
                    $ids[(int) $petId] = (int) $petId;
                });
        }

        return array_values($ids);
    }
}
