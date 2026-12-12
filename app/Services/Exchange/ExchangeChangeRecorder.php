<?php

namespace App\Services\Exchange;

use App\Models\ExchangeChange;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the changes feed: every time a post or its pet is saved, the case's row
 * moves to the end of the feed as an upsert while it is shared, or as a delete
 * the first time it stops being shared. A case never shared leaves no trace.
 *
 * Does nothing while the exchange is off; `app:exchange-backfill` seeds the feed
 * when it is turned on.
 */
class ExchangeChangeRecorder
{
    public function __construct(private MeidamDocumentBuilder $builder) {}

    public function record(LostPet|FoundPet|SeenPet $post, bool $deleted = false): void
    {
        if (! config('biz.exchange.enabled')) {
            return;
        }

        $pet = $post->petable;

        if (! $pet instanceof Pet) {
            return;
        }

        $shared = ! $deleted && $post->isSharedWithPartners();
        $previous = ExchangeChange::query()->where('post_type', $post->getMorphClass())->where('post_id', $post->getKey())->first();

        if (! $shared && ($previous === null || $previous->event === ExchangeChange::DELETE)) {
            return;
        }

        $origin = $this->builder->origin($pet);
        $location = $post->location;

        DB::transaction(function () use ($previous, $post, $shared, $origin, $pet, $location): void {
            $previous?->delete();

            ExchangeChange::query()->create([
                'post_type' => $post->getMorphClass(),
                'post_id' => $post->getKey(),
                'event' => $shared ? ExchangeChange::UPSERT : ExchangeChange::DELETE,
                'origin_id' => $origin['id'],
                'origin_url' => $origin['url'],
                'kind' => $post->kind()->value,
                'species' => $pet->species,
                'state' => $location->state,
                'lat' => $location->lat,
                'lng' => $location->lng,
                'occurred_at' => now(),
            ]);
        });
    }

    /**
     * Queries the case rather than reading the pet's relations: loading them on a
     * pet being created would cache "no post" on the caller's model.
     */
    public function recordPet(Pet $pet, bool $deleted = false): void
    {
        if (! config('biz.exchange.enabled')) {
            return;
        }

        $post = $pet->lostPet()->first() ?? $pet->foundPet()->first() ?? $pet->seenPet()->first();

        if ($post !== null) {
            $this->record($post, $deleted);
        }
    }
}
