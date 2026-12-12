<?php

namespace App\Services\SocialGroups;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Utils\Enums\Species;

/**
 * Turns a case (MMN) into the search area its post covers: the province, city
 * and neighborhood of the post's location, plus the pet's species.
 */
class PetSearchScopeResolver
{
    public function forPet(Pet $pet): ?SocialGroupSearchScope
    {
        $post = $pet->getPostModel();

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return null;
        }

        $location = $post->location;

        if (blank($location->state)) {
            return null;
        }

        return new SocialGroupSearchScope(
            $this->knownState((string) $location->state),
            $this->clean($location->city),
            $this->clean($location->zone),
            Species::tryFrom((string) $pet->species),
        );
    }

    /**
     * Locations store free text; the search form only accepts the official
     * province names, so fall back to the closest case-insensitive match.
     */
    private function knownState(string $state): string
    {
        $states = array_keys(config('biz.geo.states'));

        foreach ($states as $candidate) {
            if (mb_strtolower($candidate) === mb_strtolower(trim($state))) {
                return $candidate;
            }
        }

        return trim($state);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
