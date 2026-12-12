<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A lost or found post whose owner asked to be counted in for the caminatas
 * solidarias de búsqueda of their zone. Opt-in: nobody is in until they say so,
 * on the form or later from the post. Being in only lets the team reach out to
 * build the zone's group; it shares the contact with nobody.
 *
 * @property Carbon|null $search_walks_opted_in_at
 */
trait HasSearchWalksOptin
{
    public function initializeHasSearchWalksOptin(): void
    {
        $this->mergeFillable(['search_walks_opted_in_at']);
        $this->mergeCasts(['search_walks_opted_in_at' => 'datetime']);
    }

    public function wantsSearchWalks(): bool
    {
        return $this->search_walks_opted_in_at !== null;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWantsSearchWalks(Builder $query): Builder
    {
        return $query->whereNotNull($query->qualifyColumn('search_walks_opted_in_at'));
    }
}
