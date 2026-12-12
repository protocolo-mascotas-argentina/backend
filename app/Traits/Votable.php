<?php

namespace App\Traits;

use App\Models\Vote;
use App\Utils\Votes\VoteItems;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Trait Votable
 *
 * @mixin Model
 */
trait Votable
{
    public function isVotedBy(Model $user, ?string $type = null): bool
    {
        if (\is_a($user, \config('auth.providers.users.model'))) {
            if ($this->relationLoaded('voters')) {
                return $this->voters->contains($user);
            }

            return $this->voters()
                ->where(\config('vote.user_foreign_key'), $user->getKey())
                ->when(\is_string($type), function ($builder) use ($type) {
                    $builder->where('vote_type', (string) new VoteItems($type));
                })
                ->exists();
        }

        return false;
    }

    /**
     * How the given user voted on each of these records, in one query, for
     * lists that would otherwise ask {@see isUpVotedBy()} once per row.
     *
     * @param  iterable<int, int>  $ids
     * @return array<int, string> record id => 'up' | 'down'
     */
    public static function votesBy(?Model $user, iterable $ids): array
    {
        if (is_null($user)) {
            return [];
        }

        return Vote::query()
            ->where(\config('vote.user_foreign_key'), $user->getKey())
            ->where('votable_type', (new self)->getMorphClass())
            ->whereIn('votable_id', collect($ids)->all())
            ->pluck('vote_type', 'votable_id')
            ->map(fn (string $type): string => $type === VoteItems::UP ? 'up' : 'down')
            ->all();
    }

    /**
     * Return voters.
     */
    public function voters(): BelongsToMany
    {
        return $this->belongsToMany(
            \config('auth.providers.users.model'),
            \config('vote.votes_table'),
            'votable_id',
            \config('vote.user_foreign_key')
        )
            ->where('votable_type', $this->getMorphClass());
    }

    /**
     * @return bool
     */
    public function isUpVotedBy(?Model $user = null)
    {
        if (is_null($user)) {
            return false;
        }

        return $this->isVotedBy($user, VoteItems::UP);
    }

    /**
     * Return up voters.
     */
    public function upVoters(): BelongsToMany
    {
        return $this->voters()->where('vote_type', VoteItems::UP);
    }

    /**
     * @return bool
     */
    public function isDownVotedBy(?Model $user = null)
    {
        if (is_null($user)) {
            return false;
        }

        return $this->isVotedBy($user, VoteItems::DOWN);
    }

    /**
     * Return down voters.
     */
    public function downVoters(): BelongsToMany
    {
        return $this->voters()->where('vote_type', VoteItems::DOWN);
    }

    /**
     * Return votes balance.
     */
    public function votesBalance(): int
    {
        $upVotesCount = $this->upVoters()->count();
        $downVotesCount = $this->downVoters()->count();

        return $upVotesCount - $downVotesCount;
    }
}
