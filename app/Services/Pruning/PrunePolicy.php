<?php

namespace App\Services\Pruning;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The rules one kind of post is pruned by. Everything kind-agnostic (tombstone,
 * photo, the shared cascade, stats) lives in PetPostPruner; a kind only says
 * which posts are old enough, what holds one back, and what it alone links to.
 */
interface PrunePolicy
{
    public function kind(): PetPostKind;

    /**
     * Days without activity after which a post of this kind may go.
     */
    public function afterDays(): int;

    /**
     * Cheap first cut: posts quiet since the cutoff and never part of a reunion,
     * oldest first. verdict() has the last word on each.
     *
     * @return Builder<LostPet>|Builder<FoundPet>|Builder<SeenPet>
     */
    public function candidates(CarbonInterface $cutoff): Builder;

    public function verdict(LostPet|FoundPet|SeenPet $post, CarbonInterface $cutoff): PruneVerdict;

    /**
     * Extra tombstone columns only this kind fills.
     *
     * @return array<string, mixed>
     */
    public function tombstoneAttributes(LostPet|FoundPet|SeenPet $post): array;

    /**
     * Deletes what only this kind links to (its pairs, its source records).
     * Runs inside the pruner's transaction, before the post itself goes.
     * Returns upload directories (public disk) to delete once committed.
     *
     * @return list<string>
     */
    public function purgeOwnRelations(LostPet|FoundPet|SeenPet $post): array;
}
