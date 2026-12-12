<?php

namespace App\Services\LocalNetwork;

use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

class FindNetworkCandidates
{
    /**
     * Find nearby post owners within the given radius of a center point.
     *
     * @return Collection<int, array{
     *     user_id: int,
     *     name: ?string,
     *     email: ?string,
     *     wants_search_walks: bool,
     *     posts: array<int, array{type: string, post_id: int, pet_name: ?string, distance_km: float, location: ?string, wants_search_walks: bool}>
     * }>
     */
    public function handle(float $lat, float $lng, int $radiusKm): Collection
    {
        $locations = Location::query()
            ->distance($lat, $lng)
            ->having('distance', '<=', $radiusKm)
            ->get()
            ->keyBy('id');

        if ($locations->isEmpty()) {
            return collect();
        }

        $locationIds = $locations->keys()->all();

        $candidates = collect();

        foreach ($this->postModels() as $type => $modelClass) {
            $modelClass::query()
                ->whereIn('location_id', $locationIds)
                ->where('status', PostStatus::ACTIVE->value)
                ->whereNotNull('user_id')
                ->with(['user', 'petable'])
                ->get()
                ->each(function ($post) use ($candidates, $locations, $type): void {
                    $user = $post->user;

                    if ($user === null) {
                        return;
                    }

                    $location = $locations->get($post->location_id);

                    $entry = $candidates->get($user->id, [
                        'user_id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'wants_search_walks' => false,
                        'posts' => [],
                    ]);

                    $wantsSearchWalks = ! $post instanceof SeenPet && $post->wantsSearchWalks();
                    $entry['wants_search_walks'] = $entry['wants_search_walks'] || $wantsSearchWalks;

                    $entry['posts'][] = [
                        'type' => $type,
                        'post_id' => $post->id,
                        'pet_name' => $post->petable?->name,
                        'distance_km' => round((float) ($location->distance ?? 0), 2),
                        'location' => $location?->title,
                        'wants_search_walks' => $wantsSearchWalks,
                    ];

                    $candidates->put($user->id, $entry);
                });
        }

        return $candidates
            ->sortByDesc('wants_search_walks')
            ->values();
    }

    /**
     * @return array<string, class-string>
     */
    protected function postModels(): array
    {
        return [
            'lost' => LostPet::class,
            'found' => FoundPet::class,
            'seen' => SeenPet::class,
        ];
    }
}
