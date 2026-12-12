<?php

namespace App\Services\ReviewList;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The community's votes on one pair, as a list shows them: who took part is
 * public to signed-in visitors, which way each one voted never is, and the
 * totals only appear once the viewer has voted, so nobody follows the crowd.
 */
class ReviewListVoteTally
{
    /**
     * @param  Collection<int, User>  $voters  Most recent first.
     */
    public function __construct(
        public readonly int $up,
        public readonly int $down,
        public readonly Collection $voters,
        public readonly ?string $viewerVote,
        public readonly bool $viewerMayVote = false,
        public readonly bool $viewerIsOwner = false,
    ) {}

    public function hasViewerVoted(): bool
    {
        return $this->viewerVote !== null;
    }

    public function total(): int
    {
        return $this->up + $this->down;
    }
}
