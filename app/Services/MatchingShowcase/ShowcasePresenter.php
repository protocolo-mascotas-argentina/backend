<?php

namespace App\Services\MatchingShowcase;

use App\Models\MatchingShowcase;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Cache;

/**
 * The published showcases, ready for the page. Cached until any showcase
 * changes, so /como-funciona replays them without touching the database.
 *
 * Links to the lost post and to the comparisons are frozen in the snapshot
 * but only handed out once staff ticked that the owner was consulted.
 *
 * Whether the search is still going is read live from the lost post, never
 * frozen: a case reunited after its build must not claim we keep looking.
 * ShowcaseGuard clears the cache when a showcased post changes status.
 */
class ShowcasePresenter
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function published(): array
    {
        return Cache::rememberForever(MatchingShowcase::PUBLIC_CACHE_KEY, fn (): array => MatchingShowcase::query()
            ->published()
            ->with('lostPet:id,status')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (MatchingShowcase $showcase): bool => $showcase->isPublishable())
            ->map(fn (MatchingShowcase $showcase): array => $this->present($showcase))
            ->values()
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function present(MatchingShowcase $showcase): array
    {
        $snapshot = $showcase->snapshot;
        $snapshot['searching'] = $showcase->lostPet->status === PostStatus::ACTIVE->value;

        if (! $showcase->owner_consulted) {
            $snapshot['lost']['url'] = null;
            $snapshot['finalists'] = array_map(fn (array $finalist): array => [...$finalist, 'url' => null], $snapshot['finalists']);
        }

        return $snapshot;
    }
}
