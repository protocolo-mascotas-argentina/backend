<?php

namespace App\Services\MatchCase;

use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\Comparison\CommunityVotes;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;

/**
 * Decides which comparisons are worth putting in front of the two families.
 *
 * A comparison only gets promoted once it looks compatible, both posts are
 * still active and the community backed it: the two families involved cannot
 * vote their own coincidence up, so their votes are stripped from the balance.
 */
class MatchCaseGate
{
    public function __construct(
        private readonly MatchingSettings $settings,
        private readonly MatchCaseOpener $opener,
        private readonly CommunityVotes $votes,
    ) {}

    public function isEligible(PetComparison $comparison): bool
    {
        if ($this->hasCase($comparison)) {
            return false;
        }

        if (! $this->postsAreActive($comparison)) {
            return false;
        }

        if ($comparison->match < $this->settings->matchThreshold && ! $comparison->isPhotoEscalated()) {
            return false;
        }

        return $this->communityBalance($comparison) >= $this->minimumVotesBalance();
    }

    /**
     * Votes balance with everyone running either post removed, so a family
     * cannot push its own coincidence into the process.
     */
    public function communityBalance(PetComparison $comparison): int
    {
        return $this->votes->balance($comparison);
    }

    /**
     * Promotes the comparison when it qualifies on its own merits.
     */
    public function promoteIfEligible(PetComparison $comparison): ?MatchCase
    {
        if (! $this->isEligible($comparison)) {
            return null;
        }

        return $this->opener->open($comparison, null);
    }

    /**
     * Admin override: thresholds and votes are ignored, but a case is still
     * only opened once and only over posts that are still active.
     */
    public function forcePromote(PetComparison $comparison, User $admin): ?MatchCase
    {
        if ($this->hasCase($comparison) || ! $this->postsAreActive($comparison)) {
            return null;
        }

        return $this->opener->open($comparison, $admin);
    }

    /**
     * Both families said "es mi mascota" from a review list. Their own votes
     * never count towards the community balance, but agreeing with each other
     * is a stronger signal than any vote: the case opens straight away.
     */
    public function promoteOnMutualConfirmation(PetComparison $comparison): ?MatchCase
    {
        if ($this->hasCase($comparison) || ! $this->postsAreActive($comparison)) {
            return null;
        }

        return $this->opener->open($comparison, null, 'habilitada porque las dos familias la confirmaron desde una lista de revisión');
    }

    public function minimumVotesBalance(): int
    {
        return (int) config('biz.match_cases.min_votes_balance', 2);
    }

    private function hasCase(PetComparison $comparison): bool
    {
        return MatchCase::withTrashed()
            ->where('pet_comparison_id', $comparison->id)
            ->orWhere(function ($query) use ($comparison): void {
                $query->where('lost_pet_id', $comparison->lost_pet_id)
                    ->where('found_pet_id', $comparison->found_pet_id);
            })
            ->exists();
    }

    private function postsAreActive(PetComparison $comparison): bool
    {
        $lostPet = $comparison->lostPet;
        $foundPet = $comparison->foundPet;

        if ($lostPet === null || $foundPet === null) {
            return false;
        }

        return $lostPet->status === PostStatus::ACTIVE->value
            && $foundPet->status === PostStatus::ACTIVE->value;
    }
}
