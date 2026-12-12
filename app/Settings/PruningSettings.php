<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Old posts that no longer help anyone are compacted into a tombstone and
 * deleted with everything linked to them (App\Services\Pruning\PetPostPruner).
 * Off at deploy: run `app:prune-pet-posts --dry-run` first and read the counts.
 */
class PruningSettings extends Settings
{
    public bool $enabled;

    /**
     * Days without activity after which a seen post is pruned, unless an open
     * pair or a reunion holds it.
     */
    public int $seenAfterDays;

    /**
     * Most posts pruned per scheduled run.
     */
    public int $dailyLimit;

    public static function group(): string
    {
        return 'pruning';
    }
}
