<?php

namespace App\Services\ContactUnlock;

use App\Enums\ContactUnlockVerdict;
use App\Enums\PetPostAbility;
use App\Enums\ReputationAction;
use App\Enums\SighterAnswer;
use App\Models\ContactUnlock;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\Comparison\CommunityVotes;
use App\Services\Reputation\ReputationGate;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use Illuminate\Support\Collection;

/**
 * Who gets a matched post's contact details without asking the team.
 *
 * A family running a lost or found post sees the other side of a match once
 * the engine finds it alike enough and at least one person outside both
 * families backed it with a vote. It works at every privacy level: the level
 * keeps details away from strangers, not from a match. Lost and found go both
 * ways; a sighting only hands the sighter's details to the lost family.
 *
 * The sighter can also open their side themselves: answering "¡es este!" on a
 * look-alike and agreeing to share their contact stands in for the engine
 * score and the community vote on that pair (never the other way round).
 *
 * Nothing is stored as a grant: every look is decided here, so closing a post,
 * a block, a ban, a downvote or the team holding the details (on the post or
 * on the pair's match case) stops it at once.
 */
class ContactUnlockGate
{
    public function __construct(
        private readonly MatchingSettings $settings,
        private readonly CommunityVotes $votes,
        private readonly ReputationGate $reputation,
    ) {}

    /**
     * The pair through which the viewer reaches the target post, if they run
     * a post that matches it. An unlockable pair wins over a waiting one.
     */
    public function pairFor(User $viewer, LostPet|FoundPet|SeenPet $target): ?ContactUnlockPair
    {
        $candidates = $this->candidates($viewer, $target);

        return $candidates->first(fn (ContactUnlockPair $pair): bool => $this->verdict($viewer, $pair) === ContactUnlockVerdict::Unlockable)
            ?? $candidates->first();
    }

    /**
     * The pair as the viewer sees it from a comparison or sighting page, when
     * they run the side that is allowed to look.
     */
    public function pairOf(User $viewer, PetComparison|PetSightseeing $pair): ?ContactUnlockPair
    {
        if (! $this->isCompatible($pair)) {
            return null;
        }

        $lostPet = $pair->lostPet;
        $other = $pair instanceof PetComparison ? $pair->foundPet : $pair->seenPet;

        if ($lostPet === null || $other === null) {
            return null;
        }

        if ($viewer->can(PetPostAbility::Manage, $lostPet) && ! $viewer->can(PetPostAbility::Manage, $other)) {
            return new ContactUnlockPair($pair, $lostPet, $other);
        }

        if ($other instanceof FoundPet && $viewer->can(PetPostAbility::Manage, $other) && ! $viewer->can(PetPostAbility::Manage, $lostPet)) {
            return new ContactUnlockPair($pair, $other, $lostPet);
        }

        return null;
    }

    public function verdict(User $viewer, ContactUnlockPair $pair): ContactUnlockVerdict
    {
        if ($this->isWithheld($viewer, $pair)) {
            return ContactUnlockVerdict::Withheld;
        }

        if (! $this->isVouchedBySighter($pair->pair) && $this->votes->balance($pair->pair) < $this->minimumVotesBalance()) {
            return ContactUnlockVerdict::AwaitingVotes;
        }

        if (! $this->hasUnlocked($viewer, $pair->targetPost) && $this->capReached($viewer, $pair->viewerPost)) {
            return ContactUnlockVerdict::CapReached;
        }

        return ContactUnlockVerdict::Unlockable;
    }

    public function hasUnlocked(User $viewer, LostPet|FoundPet|SeenPet $target): bool
    {
        return ContactUnlock::query()
            ->where('user_id', $viewer->id)
            ->where('target_post_type', $target->getMorphClass())
            ->where('target_post_id', $target->id)
            ->exists();
    }

    public function capReached(User $viewer, LostPet|FoundPet $viewerPost): bool
    {
        $unlocks = ContactUnlock::query()->where('user_id', $viewer->id);

        return (clone $unlocks)->where('created_at', '>=', now()->startOfDay())->count() >= (int) config('biz.contact_unlock.daily_cap')
            || (clone $unlocks)->count() >= (int) config('biz.contact_unlock.total_cap')
            || (clone $unlocks)
                ->where('viewer_post_type', $viewerPost->getMorphClass())
                ->where('viewer_post_id', $viewerPost->id)
                ->count() >= (int) config('biz.contact_unlock.per_post_cap');
    }

    public function minimumVotesBalance(): int
    {
        return (int) config('biz.contact_unlock.min_votes_balance', 1);
    }

    /**
     * @return Collection<int, ContactUnlockPair>
     */
    private function candidates(User $viewer, LostPet|FoundPet|SeenPet $target): Collection
    {
        $active = PostStatus::ACTIVE->value;

        $pairs = match (true) {
            $target instanceof LostPet => PetComparison::query()
                ->where('lost_pet_id', $target->id)
                ->whereIn('found_pet_id', FoundPet::query()->managedBy($viewer)->where('status', $active)->select('id'))
                ->with('foundPet')
                ->get(),
            $target instanceof FoundPet => PetComparison::query()
                ->where('found_pet_id', $target->id)
                ->whereIn('lost_pet_id', LostPet::query()->managedBy($viewer)->where('status', $active)->select('id'))
                ->with('lostPet')
                ->get(),
            default => PetSightseeing::query()
                ->where('seen_pet_id', $target->id)
                ->whereIn('lost_pet_id', LostPet::query()->managedBy($viewer)->where('status', $active)->select('id'))
                ->with('lostPet')
                ->get(),
        };

        return $pairs
            ->filter(fn (PetComparison|PetSightseeing $pair): bool => $this->isCompatible($pair))
            ->sortByDesc('match')
            ->map(fn (PetComparison|PetSightseeing $pair): ContactUnlockPair => new ContactUnlockPair(
                $pair,
                $target instanceof LostPet ? $pair->foundPet : $pair->lostPet,
                $target,
            ))
            ->filter(fn (ContactUnlockPair $pair): bool => ! $viewer->can(PetPostAbility::Manage, $pair->targetPost))
            ->values();
    }

    private function isCompatible(PetComparison|PetSightseeing $pair): bool
    {
        if ($pair->isOwnerDismissed()) {
            return false;
        }

        return $pair->match >= $this->settings->matchThreshold
            || $pair->isPhotoEscalated()
            || $pair->isRescued()
            || $this->isVouchedBySighter($pair);
    }

    /**
     * Whether the person who reported the sighting said this lost pet is the
     * one they saw and agreed to share their contact with its family.
     */
    public function isVouchedBySighter(PetComparison|PetSightseeing $pair): bool
    {
        if (! $pair instanceof PetSightseeing || $pair->seenPet?->user_id === null) {
            return false;
        }

        return SighterVerdict::query()
            ->where('pet_sightseeing_id', $pair->id)
            ->where('user_id', $pair->seenPet->user_id)
            ->where('answer', SighterAnswer::ThisIsIt)
            ->where('shares_contact', true)
            ->exists();
    }

    private function isWithheld(User $viewer, ContactUnlockPair $pair): bool
    {
        if ($viewer->isBanned() || ! $viewer->can(PetPostAbility::Manage, $pair->viewerPost)) {
            return true;
        }

        if ($this->reputation->denies($viewer, ReputationAction::UnlockContact)) {
            return true;
        }

        if ($pair->targetPost->contact_via_team_at !== null) {
            return true;
        }

        if ($pair->targetPost->source === Source::Partner || $pair->viewerPost->source === Source::Partner) {
            return true;
        }

        if ($pair->pair instanceof PetComparison && $pair->pair->matchCase?->contacts_hidden_at !== null) {
            return true;
        }

        if ($pair->viewerPost->status !== PostStatus::ACTIVE->value || $pair->targetPost->status !== PostStatus::ACTIVE->value) {
            return true;
        }

        return $this->targetManagers($pair->targetPost)
            ->contains(fn (User $manager): bool => UserBlock::between($viewer, $manager));
    }

    /**
     * @return Collection<int, User>
     */
    public function targetManagers(LostPet|FoundPet|SeenPet $target): Collection
    {
        if ($target instanceof SeenPet) {
            return collect([$target->user])->filter()->values();
        }

        return $target->managers();
    }
}
