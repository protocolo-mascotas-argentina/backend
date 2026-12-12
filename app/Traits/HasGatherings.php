<?php

namespace App\Traits;

use App\Models\FoundPet;
use App\Models\Gathering;
use App\Services\Gatherings\GatheringCaseAssignments;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Gatherings helping with a lost or found case (gathering_lost_pet /
 * found_pet_gathering). Who may assign them is
 * {@see GatheringCaseAssignments}.
 */
trait HasGatherings
{
    /**
     * @return BelongsToMany<Gathering, $this>
     */
    public function gatherings(): BelongsToMany
    {
        return $this->belongsToMany(Gathering::class)
            ->withPivot(['assigned_by', 'status', 'notes', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Gathering, $this>
     */
    public function activeGatherings(): BelongsToMany
    {
        return $this->gatherings()->wherePivot('status', 'active');
    }

    /**
     * URL of a gathering assignment action (attach, detach, update-status)
     * for this case. Pass '__SLUG__' to build a template for the browser.
     */
    public function gatheringRoute(string $action, string $gatheringSlug): string
    {
        return $this instanceof FoundPet
            ? route("gatherings.found-pets.{$action}", ['gathering' => $gatheringSlug, 'foundPet' => $this->id])
            : route("gatherings.lost-pets.{$action}", ['gathering' => $gatheringSlug, 'lostPet' => $this->id]);
    }
}
