<?php

namespace App\Services\SocialGroups;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\SocialGroup;
use App\Utils\Enums\Species;
use Illuminate\Support\Collection;

/**
 * Picks the community groups worth recommending on a pet post: those whose
 * coverage circle contains the post's location and that serve the pet's species,
 * best rated and closest first.
 */
class FindGroupsForPost
{
    /**
     * @return Collection<int, SocialGroup>
     */
    public function handle(LostPet|FoundPet|SeenPet $post, ?int $limit = null): Collection
    {
        $location = $post->location;

        if ($location->lat === null || $location->lng === null) {
            return collect();
        }

        return SocialGroup::query()
            ->active()
            ->forSpecies($this->species($post))
            ->covering((float) $location->lat, (float) $location->lng)
            ->where(function ($query): void {
                $query
                    ->whereNull('rating')
                    ->orWhere('rating', '>=', (int) config('biz.social_groups.min_recommend_rating', 3));
            })
            ->orderByDesc('rating')
            ->orderBy('distance')
            ->limit($limit ?? (int) config('biz.social_groups.recommend_limit', 6))
            ->get();
    }

    private function species(LostPet|FoundPet|SeenPet $post): ?Species
    {
        $pet = $post->petable;

        return $pet instanceof Pet ? Species::tryFrom((string) $pet->species) : null;
    }
}
