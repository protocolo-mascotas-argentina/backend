<?php

namespace App\Traits;

use App\Models\ReunionReaction;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * A model that can stand as a card on the reunions wall: a ReunitedPet, or a
 * lost / found post marked as reunited without one.
 *
 * @property Carbon|null $reunions_wall_hidden_at
 * @property int $reunions_wall_milestone
 */
trait AppearsOnReunionsWall
{
    public function initializeAppearsOnReunionsWall(): void
    {
        $this->mergeFillable(['reunions_wall_hidden_at', 'reunions_wall_milestone']);
        $this->mergeCasts([
            'reunions_wall_hidden_at' => 'datetime',
            'reunions_wall_milestone' => 'integer',
        ]);
    }

    public function reunionReactions(): MorphMany
    {
        return $this->morphMany(ReunionReaction::class, 'reactable');
    }

    public function isHiddenFromReunionsWall(): bool
    {
        return $this->reunions_wall_hidden_at !== null;
    }
}
