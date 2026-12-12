<?php

namespace App\Services\LocalNetwork;

use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\Vote;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

/**
 * Who to invite to a network. Helpers are people who already proved they care
 * about the zone (reunited families, sighting authors); beneficiaries are the
 * families searching right now, invited so they get help, not asked for it.
 *
 * @phpstan-type Suggestion array{
 *     user_id: int,
 *     name: ?string,
 *     first_name: string,
 *     email: string,
 *     area: ?string,
 *     distance_km: float,
 *     reunited: bool,
 *     wants_search_walks: bool,
 *     sightings: int,
 *     votes: int,
 *     helpfulness: int,
 *     last_seen: ?string
 * }
 */
class SuggestNetworkParticipants
{
    public function __construct(private InviteEligibility $eligibility) {}

    /**
     * @return array{helpers: Collection<int, Suggestion>, beneficiaries: Collection<int, Suggestion>}
     */
    public function handle(float $lat, float $lng, int $radiusKm, ?LocalNetwork $network = null, ?int $excludeUserId = null): array
    {
        $locations = Location::query()
            ->distance($lat, $lng)
            ->having('distance', '<=', $radiusKm)
            ->get()
            ->keyBy('id');

        if ($locations->isEmpty()) {
            return ['helpers' => collect(), 'beneficiaries' => collect()];
        }

        $locationIds = $locations->keys()->all();
        $since = now()->subMonths((int) config('biz.local_network.helper_lookback_months'));

        /** @var array<int, array{distance: float, area: ?string, reunited: bool, beneficiary: bool, walks: bool}> $people */
        $people = [];

        $note = function ($post, bool $reunited, bool $beneficiary, bool $walks = false) use (&$people, $locations): void {
            $location = $locations->get($post->location_id);
            $distance = round((float) ($location->distance ?? 0), 2);
            $current = $people[$post->user_id] ?? ['distance' => $distance, 'area' => null, 'reunited' => false, 'beneficiary' => false, 'walks' => false];

            $people[$post->user_id] = [
                'distance' => min($current['distance'], $distance),
                'area' => $current['area'] ?? ($location?->zone ?: $location?->city),
                'reunited' => $current['reunited'] || $reunited,
                'beneficiary' => $current['beneficiary'] || $beneficiary,
                'walks' => $current['walks'] || $walks,
            ];
        };

        foreach ([LostPet::class, FoundPet::class] as $modelClass) {
            $modelClass::query()
                ->whereIn('location_id', $locationIds)
                ->whereNotNull('user_id')
                ->where(fn ($query) => $query
                    ->where('status', PostStatus::ACTIVE->value)
                    ->orWhere(fn ($reunited) => $reunited
                        ->where('status', PostStatus::REUNITED->value)
                        ->where('updated_at', '>=', $since)))
                ->get(['id', 'user_id', 'location_id', 'status', 'search_walks_opted_in_at'])
                ->each(fn ($post) => $note(
                    $post,
                    $post->status === PostStatus::REUNITED->value,
                    $post->status === PostStatus::ACTIVE->value,
                    $post->status === PostStatus::ACTIVE->value && $post->wantsSearchWalks(),
                ));
        }

        SeenPet::query()
            ->whereIn('location_id', $locationIds)
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $since)
            ->get(['id', 'user_id', 'location_id'])
            ->each(fn ($post) => $note($post, false, false));

        unset($people[$excludeUserId]);

        $blocked = $this->eligibility->blockedUserIds($network, array_keys($people));
        $people = array_diff_key($people, array_flip($blocked->all()));

        if (empty($people)) {
            return ['helpers' => collect(), 'beneficiaries' => collect()];
        }

        $userIds = array_keys($people);

        $users = User::query()
            ->whereIn('id', $userIds)
            ->whereNull('banned_at')
            ->whereNull('anonymized_at')
            ->whereNull('local_network_invites_opted_out_at')
            ->get(['id', 'name', 'email', 'last_seen'])
            ->keyBy('id');

        $sightings = SeenPet::query()
            ->whereIn('user_id', $userIds)
            ->where('created_at', '>=', $since)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $votes = Vote::query()
            ->whereIn('user_id', $userIds)
            ->where('created_at', '>=', $since)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $suggestions = collect($people)
            ->filter(fn (array $person, int $userId): bool => $users->has($userId))
            ->map(function (array $person, int $userId) use ($users, $sightings, $votes): array {
                $user = $users->get($userId);
                $sightingCount = (int) ($sightings[$userId] ?? 0);
                $voteCount = (int) ($votes[$userId] ?? 0);

                return [
                    'user_id' => $userId,
                    'name' => $user->name,
                    'first_name' => $this->firstName($user->name),
                    'email' => $user->email,
                    'area' => $person['area'],
                    'distance_km' => $person['distance'],
                    'reunited' => $person['reunited'],
                    'wants_search_walks' => $person['walks'],
                    'beneficiary' => $person['beneficiary'],
                    'sightings' => $sightingCount,
                    'votes' => $voteCount,
                    'helpfulness' => $sightingCount * 3 + $voteCount,
                    'last_seen' => $user->last_seen?->toIso8601String(),
                ];
            });

        [$beneficiaries, $helpers] = $suggestions->partition(fn (array $row): bool => $row['beneficiary']);

        $limit = (int) config('biz.local_network.max_suggestions');

        return [
            'helpers' => $helpers
                ->filter(fn (array $row): bool => $row['reunited'] || $row['helpfulness'] > 0)
                ->sortBy([
                    ['helpfulness', 'desc'],
                    ['reunited', 'desc'],
                    ['last_seen', 'desc'],
                    ['distance_km', 'asc'],
                ])
                ->map(fn (array $row): array => collect($row)->except('beneficiary')->all())
                ->take($limit)
                ->values(),
            'beneficiaries' => $beneficiaries
                ->sortBy([
                    ['wants_search_walks', 'desc'],
                    ['distance_km', 'asc'],
                ])
                ->map(fn (array $row): array => collect($row)->except('beneficiary')->all())
                ->take($limit)
                ->values(),
        ];
    }

    /**
     * @return array{helpers: Collection<int, Suggestion>, beneficiaries: Collection<int, Suggestion>}
     */
    public function forNetwork(LocalNetwork $network, ?int $excludeUserId = null): array
    {
        return $this->handle($network->center_lat, $network->center_lng, $network->radius_km, $network, $excludeUserId);
    }

    private function firstName(?string $name): string
    {
        $first = trim(explode(' ', trim((string) $name))[0]);

        return $first !== '' ? $first : 'Vecino/a';
    }
}
