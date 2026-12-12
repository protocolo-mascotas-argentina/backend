<?php

namespace App\Policies;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;

/**
 * External links belong to the case: its owner curates them, staff with the
 * `add links` permission curate every case and are the only ones who can change
 * a link's safety verdict.
 */
class LinkPolicy
{
    public function create(User $user, Pet $pet): bool
    {
        return $this->managesCase($user, $pet->getCasePost());
    }

    public function delete(User $user, Link $link): bool
    {
        return $this->managesCase($user, $this->caseOf($link));
    }

    public function moderate(User $user): bool
    {
        return $user->can('add links');
    }

    /**
     * Unverified links stay hidden from the public; the case owner and staff
     * still see them so they can fix or drop them.
     */
    public function viewUnverified(?User $user, Link $link): bool
    {
        return $user !== null && $this->managesCase($user, $this->caseOf($link));
    }

    private function caseOf(Link $link): LostPet|FoundPet|SeenPet|null
    {
        $post = $link->linkable;

        return $post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet
            ? $post
            : null;
    }

    private function managesCase(User $user, LostPet|FoundPet|SeenPet|null $post): bool
    {
        if ($user->can('add links')) {
            return true;
        }

        return $post !== null && $user->can(PetPostAbility::Manage, $post);
    }
}
