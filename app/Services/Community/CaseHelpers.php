<?php

namespace App\Services\Community;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\PetSupport;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\Vote;
use BeyondCode\Comments\Comment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Everyone who lent a hand on a case: supported the post, commented on the
 * pet, voted on one of its comparisons or sightings, or reported a public
 * sighting the engine paired with it. The post's own author is left out: a
 * reunion story thanks the community, not the family.
 *
 * Sighting reporters only count when their post is public (privacy level 1),
 * the same rule {@see FacePile::reporter()} uses to credit them.
 */
class CaseHelpers
{
    /**
     * @return Builder<User>
     */
    public function query(LostPet|FoundPet|SeenPet $post): Builder
    {
        $helperIds = PetSupport::query()
            ->select('user_id')
            ->where('supportable_type', $post->getMorphClass())
            ->where('supportable_id', $post->getKey())
            ->union(Comment::query()
                ->select('user_id')
                ->where('commentable_type', (new Pet)->getMorphClass())
                ->where('commentable_id', $post->petable_id))
            ->union(Comment::query()
                ->select('user_id')
                ->where('commentable_type', (new PetComparison)->getMorphClass())
                ->whereIn('commentable_id', $this->comparisonIds($post)))
            ->union(Vote::query()
                ->select(config('vote.user_foreign_key'))
                ->where(fn (Builder $votes) => $votes
                    ->where(fn (Builder $pairs) => $pairs
                        ->where('votable_type', (new PetComparison)->getMorphClass())
                        ->whereIn('votable_id', $this->comparisonIds($post)))
                    ->orWhere(fn (Builder $pairs) => $pairs
                        ->where('votable_type', (new PetSightseeing)->getMorphClass())
                        ->whereIn('votable_id', $this->sightseeingIds($post)))));

        if ($post instanceof LostPet) {
            $helperIds->union(SeenPet::query()
                ->select('user_id')
                ->where('privacy_level', 1)
                ->whereIn('id', PetSightseeing::query()->select('seen_pet_id')->where('lost_pet_id', $post->getKey())));
        }

        return User::query()
            ->whereIn('id', $helperIds)
            ->when($post->user_id !== null, fn (Builder $users) => $users->whereKeyNot($post->user_id));
    }

    /**
     * @return Builder<PetComparison>
     */
    private function comparisonIds(LostPet|FoundPet|SeenPet $post): Builder
    {
        $column = match (true) {
            $post instanceof LostPet => 'lost_pet_id',
            $post instanceof FoundPet => 'found_pet_id',
            default => null,
        };

        return PetComparison::query()
            ->select('id')
            ->when($column === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($column !== null, fn (Builder $query) => $query->where($column, $post->getKey()));
    }

    /**
     * @return Builder<PetSightseeing>
     */
    private function sightseeingIds(LostPet|FoundPet|SeenPet $post): Builder
    {
        $column = match (true) {
            $post instanceof LostPet => 'lost_pet_id',
            $post instanceof SeenPet => 'seen_pet_id',
            default => null,
        };

        return PetSightseeing::query()
            ->select('id')
            ->when($column === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($column !== null, fn (Builder $query) => $query->where($column, $post->getKey()));
    }
}
