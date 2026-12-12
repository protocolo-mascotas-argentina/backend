<?php

namespace App\Services\SearchWalks;

use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SearchWalkVolunteer;
use App\Models\Zone;
use App\Services\LocalNetwork\Distance;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everyone counted in for the caminatas solidarias, one row per person: an
 * owner with two opted-in posts who also signed up as a neighbour is one
 * walker, not three. The phone left on the walks sign-up wins over the one
 * on a post's contact.
 *
 * People are grouped by the canonical zone when the catalog knows their
 * place, and by the free-text barrio (or localidad) otherwise, so the groups
 * sharpen on their own as the catalog fills in.
 *
 * @phpstan-type Reason array{kind: string, label: string, pet: ?Pet, status: ?PostStatus, opted_in_at: Carbon, location: ?Location}
 * @phpstan-type Entry array{key: string, user_id: ?int, name: ?string, email: ?string, phone: ?string, kind: string, label: string, pet: ?Pet, status: ?PostStatus, opted_in_at: Carbon, location: ?Location}
 * @phpstan-type Group array{key: string, label: string, source: string}
 * @phpstan-type Person array{
 *     key: string,
 *     user_id: ?int,
 *     name: ?string,
 *     email: ?string,
 *     phone: ?string,
 *     reasons: Collection<int, Reason>,
 *     opted_in_at: Carbon,
 *     location: ?Location,
 *     group: Group,
 *     network: ?LocalNetwork,
 *     case_pet: ?Pet,
 * }
 * @phpstan-type GroupSummary array{key: string, label: string, source: string, people: int, lost: int, found: int, volunteers: int, latest: Carbon, in_network: int, ready: bool}
 */
class SearchWalkRoster
{
    public const string KIND_LOST = 'lost';

    public const string KIND_FOUND = 'found';

    public const string KIND_VOLUNTEER = 'volunteer';

    public const string STATUS_ALL = 'all';

    public const string SOURCE_CATALOG = 'catalog';

    public const string SOURCE_TEXT = 'text';

    public const string SOURCE_NONE = 'none';

    public const string NO_ZONE_KEY = 'none';

    /** @var array<int, ?Zone> */
    private array $zonesByLocation = [];

    public function __construct(private ZoneResolver $zoneResolver) {}

    /**
     * @param  array{status?: ?string, type?: ?string, species?: ?string}  $filters
     * @return Collection<int, Person>
     */
    public function people(array $filters = []): Collection
    {
        $networks = LocalNetwork::query()
            ->whereIn('status', [LocalNetworkStatus::Forming->value, LocalNetworkStatus::Active->value])
            ->get();

        return $this->entries($filters)
            ->groupBy('key')
            ->map(fn (Collection $entries): array => $this->person($entries, $networks))
            ->sortByDesc(fn (array $person): int => $person['opted_in_at']->getTimestamp())
            ->values();
    }

    /**
     * @param  Collection<int, Person>  $people
     * @return Collection<int, GroupSummary>
     */
    public function groups(Collection $people): Collection
    {
        $minGroup = (int) config('biz.search_walks.min_group', 3);

        return $people
            ->groupBy(fn (array $person): string => $person['group']['key'])
            ->map(function (Collection $members) use ($minGroup): array {
                $group = $members->first()['group'];
                $hasKind = fn (string $kind): int => $members
                    ->filter(fn (array $person): bool => $person['reasons']->contains('kind', $kind))
                    ->count();

                return [
                    ...$group,
                    'people' => $members->count(),
                    'lost' => $hasKind(self::KIND_LOST),
                    'found' => $hasKind(self::KIND_FOUND),
                    'volunteers' => $hasKind(self::KIND_VOLUNTEER),
                    'latest' => $members->max('opted_in_at'),
                    'in_network' => $members->whereNotNull('network')->count(),
                    'ready' => $group['source'] !== self::SOURCE_NONE && $members->count() >= $minGroup,
                ];
            })
            ->sort(fn (array $a, array $b): int => [$a['source'] === self::SOURCE_NONE, $b['people']] <=> [$b['source'] === self::SOURCE_NONE, $a['people']])
            ->values();
    }

    /**
     * Each opted-in post and each volunteer sign-up, before folding them per person.
     *
     * @param  array{status?: ?string, type?: ?string, species?: ?string}  $filters
     * @return Collection<int, Entry>
     */
    private function entries(array $filters): Collection
    {
        $type = $filters['type'] ?? null;
        $species = $filters['species'] ?? null;
        $status = $filters['status'] ?? PostStatus::ACTIVE->value;

        $entries = collect();

        foreach ([self::KIND_LOST => LostPet::class, self::KIND_FOUND => FoundPet::class] as $kind => $model) {
            if ($type !== null && $type !== $kind) {
                continue;
            }

            $model::query()
                ->wantsSearchWalks()
                ->when($status !== self::STATUS_ALL, fn ($query) => $query->where('status', $status))
                ->when($species !== null, fn ($query) => $query->whereHasMorph('petable', [Pet::class], fn ($pets) => $pets->where('species', $species)))
                ->with(['user', 'contact', 'location', 'petable'])
                ->get()
                ->each(fn (LostPet|FoundPet $post) => $entries->push($this->postEntry($post, $kind)));
        }

        if (($type === null || $type === self::KIND_VOLUNTEER) && $species === null) {
            SearchWalkVolunteer::query()
                ->with(['user', 'location'])
                ->get()
                ->each(fn (SearchWalkVolunteer $volunteer) => $entries->push([
                    'key' => 'user:'.$volunteer->user_id,
                    'user_id' => $volunteer->user_id,
                    'name' => $volunteer->user->name,
                    'email' => $volunteer->user->email,
                    'phone' => $volunteer->phone,
                    'kind' => self::KIND_VOLUNTEER,
                    'label' => 'Vecino',
                    'pet' => null,
                    'status' => null,
                    'opted_in_at' => $volunteer->opted_in_at,
                    'location' => $volunteer->location,
                ]));
        }

        return $entries;
    }

    /**
     * Posts without an account still count: a guest who flipped the switch on
     * the form opted in all the same, so they fold by their contact email.
     *
     * @return Entry
     */
    private function postEntry(LostPet|FoundPet $post, string $kind): array
    {
        $user = $post->user_id === null ? null : $post->user;
        $contact = $post->contact_id === null ? null : $post->contact;
        $contactEmail = $contact?->email ? mb_strtolower(trim($contact->email)) : null;
        $contactName = trim(($contact?->firstname ?? '').' '.($contact?->lastname ?? ''));

        return [
            'key' => match (true) {
                $user !== null => 'user:'.$user->id,
                $contactEmail !== null && $contactEmail !== '' => 'email:'.$contactEmail,
                default => $kind.':'.$post->id,
            },
            'user_id' => $user?->id,
            'name' => $user?->name ?? ($contactName !== '' ? $contactName : null),
            'email' => $user?->email ?? $contact?->email,
            'phone' => $contact?->mobile,
            'kind' => $kind,
            'label' => $kind === self::KIND_LOST ? 'Perdido' : 'Encontrado',
            'pet' => $post->petable instanceof Pet ? $post->petable : null,
            'status' => PostStatus::tryFrom((string) $post->status),
            'opted_in_at' => $post->search_walks_opted_in_at,
            'location' => $post->location,
        ];
    }

    /**
     * @param  Collection<int, Entry>  $entries
     * @param  Collection<int, LocalNetwork>  $networks
     * @return Person
     */
    private function person(Collection $entries, Collection $networks): array
    {
        $entries = $entries->sortByDesc(fn (array $entry): int => $entry['opted_in_at']->getTimestamp())->values();
        $latest = $entries->firstOrFail();
        $located = $entries->first(fn (array $entry): bool => $entry['location']?->hasCoordinates() ?? false);
        $location = $located !== null ? $located['location'] : $latest['location'];

        return [
            'key' => $latest['key'],
            'user_id' => $latest['user_id'],
            'name' => $entries->pluck('name')->filter()->first(),
            'email' => $entries->pluck('email')->filter()->first(),
            'phone' => $entries->sortBy(fn (array $entry): int => $entry['kind'] === self::KIND_VOLUNTEER ? 0 : 1)->pluck('phone')->filter()->first(),
            'reasons' => $entries->map(fn (array $entry): array => [
                'kind' => $entry['kind'],
                'label' => $entry['label'],
                'pet' => $entry['pet'],
                'status' => $entry['status'],
                'opted_in_at' => $entry['opted_in_at'],
                'location' => $entry['location'],
            ]),
            'opted_in_at' => $latest['opted_in_at'],
            'location' => $location,
            'group' => $this->group($location),
            'network' => $entries->pluck('location')->filter()->map(fn (Location $place): ?LocalNetwork => $this->coveringNetwork($place, $networks))->filter()->first(),
            'case_pet' => $entries->pluck('pet')->filter()->first(),
        ];
    }

    /**
     * The name of the walking group a place falls in, or null when it has none.
     */
    public function zoneLabel(?Location $location): ?string
    {
        $group = $this->group($location);

        return $group['source'] === self::SOURCE_NONE ? null : $group['label'];
    }

    /**
     * @return Group
     */
    private function group(?Location $location): array
    {
        if ($location === null) {
            return $this->noZone();
        }

        $zone = $this->zonesByLocation[$location->id] ??= $this->zoneResolver->resolveForLocation($location);

        if ($zone !== null) {
            return ['key' => 'zone:'.$zone->id, 'label' => $zone->fullName(), 'source' => self::SOURCE_CATALOG];
        }

        foreach ([$location->zone, $location->city] as $text) {
            $slug = Zone::normalizeSlug($text);

            if ($slug !== null) {
                return ['key' => 'text:'.$slug, 'label' => trim((string) $text), 'source' => self::SOURCE_TEXT];
            }
        }

        return $this->noZone();
    }

    /**
     * @return Group
     */
    private function noZone(): array
    {
        return ['key' => self::NO_ZONE_KEY, 'label' => 'Sin zona', 'source' => self::SOURCE_NONE];
    }

    /**
     * @param  Collection<int, LocalNetwork>  $networks
     */
    private function coveringNetwork(Location $location, Collection $networks): ?LocalNetwork
    {
        if (! $location->hasCoordinates()) {
            return null;
        }

        return $networks
            ->filter(fn (LocalNetwork $network): bool => Distance::km((float) $location->lat, (float) $location->lng, $network->center_lat, $network->center_lng) <= $network->radius_km)
            ->sortBy(fn (LocalNetwork $network): float => Distance::km((float) $location->lat, (float) $location->lng, $network->center_lat, $network->center_lng))
            ->first();
    }
}
