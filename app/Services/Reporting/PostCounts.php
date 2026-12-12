<?php

namespace App\Services\Reporting;

use App\Enums\PetPostKind;
use App\Models\PetPostTombstone;
use Carbon\CarbonInterface;

/**
 * How many posts the site ever had, pruned ones included: live rows plus their
 * tombstones. Use it for anything that measures real usage.
 */
class PostCounts
{
    public function total(PetPostKind $kind): int
    {
        return $kind->modelClass()::query()->count()
            + PetPostTombstone::query()->ofKind($kind)->count();
    }

    public function createdBetween(PetPostKind $kind, CarbonInterface $from, CarbonInterface $to): int
    {
        return $kind->modelClass()::query()->whereBetween('created_at', [$from, $to])->count()
            + PetPostTombstone::query()->ofKind($kind)->whereBetween('post_created_at', [$from, $to])->count();
    }
}
