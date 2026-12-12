<?php

namespace App\Services\Comparison;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\Vote;
use App\Utils\Votes\VoteItems;

/**
 * Net votes on a pair from people outside it: whoever runs either post (the
 * holder and, on lost and found posts, the co-managers) is left out, so no
 * family can vote its own coincidence up.
 */
class CommunityVotes
{
    public function balance(PetComparison|PetSightseeing $pair): int
    {
        $excluded = $this->insiders($pair);

        $votes = Vote::query()
            ->where('votable_type', $pair->getMorphClass())
            ->where('votable_id', $pair->id)
            ->when($excluded !== [], fn ($query) => $query->whereNotIn(config('vote.user_foreign_key'), $excluded))
            ->get();

        return $votes->where('vote_type', VoteItems::UP)->count()
            - $votes->where('vote_type', VoteItems::DOWN)->count();
    }

    /**
     * @return array<int, int>
     */
    private function insiders(PetComparison|PetSightseeing $pair): array
    {
        $posts = $pair instanceof PetComparison
            ? [$pair->lostPet, $pair->foundPet]
            : [$pair->lostPet, $pair->seenPet];

        return collect($posts)
            ->filter()
            ->flatMap(fn (LostPet|FoundPet|SeenPet $post) => $post instanceof SeenPet
                ? collect([$post->user])->filter()
                : $post->managers())
            ->map(fn (User $user): int => $user->id)
            ->unique()
            ->values()
            ->all();
    }
}
