<?php

namespace App\Contracts;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;

/**
 * Marks a domain event that drives one or more pet posts to a terminal state
 * (reunited, deceased, adopted, desisted). Shared listeners such as
 * CloseComparisons rely on this contract to react uniformly.
 */
interface TerminatesPetPost
{
    /**
     * The posts that reached a terminal state.
     *
     * @return array<int, LostPet|FoundPet|SeenPet>
     */
    public function terminatedPosts(): array;

    /**
     * Whether the termination is sensitive (e.g. a deceased pet) and its
     * derived data should be handled discreetly.
     */
    public function isSensitiveTermination(): bool;
}
