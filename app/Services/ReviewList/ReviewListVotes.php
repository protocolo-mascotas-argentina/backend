<?php

namespace App\Services\ReviewList;

use App\Enums\PetPostAbility;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewListEntry;
use App\Models\User;
use App\Models\Vote;
use App\Services\MatchCase\MatchCaseGate;
use App\Utils\Votes\VoteItems;
use Illuminate\Support\Collection;

/**
 * Community votes on the pairs of a list. They are the pairs' own votes, the
 * same ones /similitudes shows, so a vote cast here also counts towards
 * opening the coincidence process.
 *
 * The families behind the two posts do not vote here: their opinion goes
 * through their family answer, which weighs more.
 */
class ReviewListVotes
{
    private const AVATARS = 8;

    public function __construct(private readonly MatchCaseGate $gate) {}

    /**
     * Every pair's tally in one query.
     *
     * @param  iterable<int, ReviewListEntry>  $entries
     * @return array<int, ReviewListVoteTally> entry id => tally
     */
    public function tallies(iterable $entries, ?User $viewer): array
    {
        $entries = collect($entries)->filter(fn (ReviewListEntry $entry): bool => $entry->pairable !== null);

        if ($entries->isEmpty()) {
            return [];
        }

        $votes = Vote::query()
            ->where(function ($query) use ($entries): void {
                $entries->groupBy('pairable_type')->each(function (Collection $group, string $type) use ($query): void {
                    $query->orWhere(fn ($pairs) => $pairs
                        ->where('votable_type', $type)
                        ->whereIn('votable_id', $group->pluck('pairable_id')));
                });
            })
            ->with(['user.profile.media'])
            ->latest('updated_at')
            ->get()
            ->groupBy(fn (Vote $vote): string => $vote->votable_type.':'.$vote->votable_id);

        return $entries->mapWithKeys(function (ReviewListEntry $entry) use ($votes, $viewer): array {
            /** @var Collection<int, Vote> $pairVotes */
            $pairVotes = $votes->get($entry->pairable_type.':'.$entry->pairable_id, collect());
            $viewerVote = $viewer === null ? null : $pairVotes->firstWhere('user_id', $viewer->id)?->vote_type;

            return [$entry->id => new ReviewListVoteTally(
                $pairVotes->where('vote_type', VoteItems::UP)->count(),
                $pairVotes->where('vote_type', VoteItems::DOWN)->count(),
                $pairVotes->pluck('user')->filter()->take(self::AVATARS)->values(),
                match ($viewerVote) {
                    VoteItems::UP => 'up',
                    VoteItems::DOWN => 'down',
                    default => null,
                },
                $viewer !== null && $this->mayVote($viewer, $entry),
                $viewer !== null && $this->isOwner($viewer, $entry),
            )];
        })->all();
    }

    public function isOwner(User $user, ReviewListEntry $entry): bool
    {
        foreach ($entry->posts() as $post) {
            if ($user->can(PetPostAbility::Manage, $post)) {
                return true;
            }
        }

        return false;
    }

    public function mayVote(User $user, ReviewListEntry $entry): bool
    {
        return $entry->reviewList->isAlive() && $entry->isOpen() && ! $this->isOwner($user, $entry);
    }

    /**
     * Votes, or takes the vote back when the same button is pressed again.
     *
     * @param  'up'|'down'  $direction
     */
    public function cast(User $user, ReviewListEntry $entry, string $direction): bool
    {
        if (! $this->mayVote($user, $entry)) {
            return false;
        }

        /** @var PetComparison|PetSightseeing $pair */
        $pair = $entry->pairable;
        $type = $direction === 'up' ? VoteItems::UP : VoteItems::DOWN;

        if ($user->hasVoted($pair, $type)) {
            $user->cancelVote($pair);
            $description = 'retiró su voto en una lista de revisión';
        } else {
            $direction === 'up' ? $user->upVote($pair) : $user->downVote($pair);
            $description = $direction === 'up' ? 'votó a favor en una lista de revisión' : 'votó en contra en una lista de revisión';
        }

        if ($direction === 'up' && $pair instanceof PetComparison) {
            $this->gate->promoteIfEligible($pair->refresh());
        }

        activity()
            ->causedBy($user)
            ->performedOn($pair)
            ->withProperties(['type' => 'info', 'review_list_id' => $entry->review_list_id])
            ->log($description);

        return true;
    }
}
