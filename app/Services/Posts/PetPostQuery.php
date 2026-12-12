<?php

namespace App\Services\Posts;

use App\Actions\GeoCodeAddressString;
use App\Contracts\PetPost;
use App\Models\Breed;
use App\Models\Location;
use App\Models\Pet;
use App\Services\Process\Color\ColorCompare;
use App\Utils\Enums\AgeRange;
use App\Utils\Enums\TagFacet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Spatie\Tags\Tag;

/**
 * The one place that turns {@see PetPostFilters} into cases.
 *
 * Searching for a pet is the same question on every screen — the map, the
 * search form, the browse grid, the moderator's finder, the public API — but
 * each screen used to write its own copy of it, so a rule fixed in one (a
 * missing coat length must not exclude a pet, an unknown gender is not a
 * filter, colours are compared perceptually rather than by string) was fixed
 * only there.
 *
 * Everything that SQL can express happens in {@see self::builder()}. Coat
 * colour cannot: it is a perceptual distance between two hex values, so it is
 * applied to the hydrated rows. {@see self::paginate()} knows the difference
 * and only pays for hydration when a colour was actually asked for.
 */
class PetPostQuery
{
    private const COUNTRY = 'Argentina';

    /**
     * Geocoding a town costs a request, and a caller usually needs the centre
     * both to search and to draw the map, so each set of filters is resolved
     * once.
     *
     * @var array<int, array{lat: float, lng: float}|null>
     */
    private array $centers = [];

    public function __construct(
        private readonly ColorCompare $colorCompare,
        private readonly GeoCodeAddressString $geoCoder,
    ) {}

    /**
     * The query for these filters, minus the coat colour match.
     *
     * @return Builder<covariant Model>
     */
    public function builder(PetPostFilters $filters): Builder
    {
        $model = $filters->kind->modelClass();

        /** @var Builder<covariant Model> $query */
        $query = $model::query()->with(['petable', 'location']);

        if ($filters->statuses !== []) {
            $query->whereIn('status', $filters->statuses);
        }

        if ($filters->petName !== null) {
            $query->where('pet_name', 'like', '%'.$filters->petName.'%');
        }

        if ($filters->species !== null) {
            $query->where('species', $filters->species);
        }

        if ($filters->gender !== null) {
            $query->where('gender', $filters->gender);
        }

        $this->applyPetAttributes($query, $filters);
        $this->applyDates($query, $filters);
        $this->applyPlace($query, $filters);

        if ($filters->sortColumn !== null) {
            $query->orderBy($filters->sortColumn, $filters->sortDescending ? 'desc' : 'asc');
        }

        if ($filters->limit !== null) {
            $query->limit($filters->limit);
        }

        return $query;
    }

    /**
     * Every case matching the filters, coat colour included.
     */
    public function results(PetPostFilters $filters): PetPostResults
    {
        $scanned = $this->builder($filters)->get();

        return new PetPostResults(
            $this->matchingCoatColors($scanned, $filters),
            $scanned->count(),
        );
    }

    /**
     * @return LengthAwarePaginator<int, covariant Model>
     */
    public function paginate(PetPostFilters $filters, int $perPage, ?int $page = null): LengthAwarePaginator
    {
        $page = $page ?? LengthAwarePaginator::resolveCurrentPage();

        if ($filters->coatColors === []) {
            return $this->builder($filters)->paginate($perPage, ['*'], 'page', $page);
        }

        $matches = $this->results($filters)->posts;

        return new LengthAwarePaginator(
            $matches->forPage($page, $perPage)->values(),
            $matches->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }

    /**
     * Where the search is centred, geocoding the town and province when the
     * caller only knows those. Null when the search is not geographical.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function center(PetPostFilters $filters): ?array
    {
        $key = spl_object_id($filters);

        if (array_key_exists($key, $this->centers)) {
            return $this->centers[$key];
        }

        return $this->centers[$key] = $this->resolveCenter($filters);
    }

    /**
     * Characteristics live on the {@see Pet}, not on the post, so they all go
     * through the same relation.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function applyPetAttributes(Builder $query, PetPostFilters $filters): void
    {
        if ($filters->ageRange !== null) {
            $range = $filters->ageRange;
            $query->whereHas('petable', function (Builder $pet) use ($range): void {
                /** @var Builder<Pet> $pet */
                match ($range) {
                    AgeRange::OFFSPRING => $pet->offspring(),
                    AgeRange::ADULT => $pet->adult(),
                    AgeRange::SENIOR => $pet->senior(),
                };
            });
        }

        if ($filters->breedId !== null) {
            $query->whereHas('petable', fn (Builder $pet) => $pet->where('breed_id', Breed::canonicalId($filters->breedId)));
        }

        if ($filters->breedName !== null) {
            $query->whereHas('petable', fn (Builder $pet) => $pet->where('breed', 'like', '%'.$filters->breedName.'%'));
        }

        if ($filters->size !== null) {
            $query->whereHas('petable', fn (Builder $pet) => $pet->whereBetween('size', [
                $filters->size - $filters->sizeTolerance,
                $filters->size + $filters->sizeTolerance,
            ]));
        }

        if ($filters->tailLength !== null) {
            $query->whereHas('petable', fn (Builder $pet) => $pet->where('tail_length', $filters->tailLength));
        }

        if ($filters->collar !== null) {
            $query->whereHas('petable', fn (Builder $pet) => $pet->where('collar', $filters->collar));
        }

        if ($filters->coatLength !== null) {
            $tolerance = $filters->coatLengthTolerance;

            $query->whereHas('petable', function (Builder $pet) use ($filters, $tolerance): void {
                if ($tolerance === 0) {
                    $pet->where('coat_length', $filters->coatLength);

                    return;
                }

                /**
                 * A tolerant search is a fuzzy one: it accepts the lengths
                 * either side of the asked-for coat, and never rejects a pet
                 * whose coat length nobody recorded — that is exactly the pet
                 * the searcher is most likely to have lost.
                 */
                $pet->whereNull('coat_length')
                    ->orWhereBetween('coat_length', [
                        $filters->coatLength - $tolerance,
                        $filters->coatLength + $tolerance,
                    ]);
            });
        }

        /**
         * Accessory tags are kept for verifying the owner, so filtering by one
         * would reveal which posts carry it.
         */
        if ($filters->tagIds !== []) {
            $names = Tag::whereIn('id', $filters->tagIds)
                ->where(fn (Builder $tag) => $tag->whereNull('type')->orWhere('type', '!=', TagFacet::Accesorio->value))
                ->pluck('name');

            if ($names->isEmpty()) {
                return;
            }

            $query->whereHas('petable', function (Builder $pet) use ($names): void {
                /** @var Builder<Pet> $pet */
                $pet->withAnyTags($names);
            });
        }
    }

    /**
     * A family looks back from the day their pet went missing; someone holding
     * or spotting an animal looks forward from it.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function applyDates(Builder $query, PetPostFilters $filters): void
    {
        $column = $filters->kind->dateColumn();

        if ($filters->occurredBefore !== null) {
            $query->where($column, '<=', $filters->occurredBefore);
        }

        if ($filters->occurredAfter !== null) {
            $query->where($column, '>=', $filters->occurredAfter);
        }
    }

    /**
     * A province narrows the search only while there is no circle to do it:
     * once the user has given a town and a radius, the circle is the answer and
     * the province is just what the geocoder needed to find it.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function applyPlace(Builder $query, PetPostFilters $filters): void
    {
        $center = $this->center($filters);

        if ($center === null || $filters->radiusKm === null) {
            if ($filters->state !== null) {
                $state = $filters->state;

                $query->whereHas('location', fn (Builder $location) => $location->where('state', $state));
            }

            return;
        }

        $radiusKm = $filters->radiusKm;

        $query->whereHas('location', function (Builder $location) use ($center, $radiusKm): void {
            /** @var Builder<Location> $location */
            $location->geofence($center['lat'], $center['lng'], 0, $radiusKm);
        });
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function resolveCenter(PetPostFilters $filters): ?array
    {
        if (! $filters->wantsGeofence()) {
            return null;
        }

        $latitude = $filters->latitude;
        $longitude = $filters->longitude;

        if ($filters->needsGeocoding() && ($filters->city !== null || $filters->state !== null)) {
            $address = implode(', ', array_filter([$filters->city, $filters->state, self::COUNTRY]));
            $geodata = $this->geoCoder->execute($address);

            $latitude = Arr::get($geodata, 'lat') ?? $latitude;
            $longitude = Arr::get($geodata, 'lng') ?? $longitude;
        }

        if ($latitude === null || $longitude === null) {
            return null;
        }

        return ['lat' => (float) $latitude, 'lng' => (float) $longitude];
    }

    /**
     * Coat colour is a perceptual distance, not an equality: two people
     * photographing the same brown dog rarely pick the same hex. A pet whose
     * colour nobody recorded is never excluded — the searcher would lose the
     * very match they are looking for.
     *
     * @param  EloquentCollection<int, Model>  $posts
     * @return Collection<int, PetPost&Model>
     */
    private function matchingCoatColors(EloquentCollection $posts, PetPostFilters $filters): Collection
    {
        $matches = [];

        foreach ($posts as $post) {
            if (! $post instanceof PetPost) {
                continue;
            }

            if ($this->coatColorsMatch($post, $filters)) {
                $matches[] = $post;
            }
        }

        return new Collection($matches);
    }

    private function coatColorsMatch(PetPost&Model $post, PetPostFilters $filters): bool
    {
        $pet = $post->getRelationValue('petable');

        if ($filters->coatColors === [] || ! $pet instanceof Pet) {
            return true;
        }

        foreach ($filters->coatColors as $slot => $color) {
            $recorded = $pet->getAttribute('coat_color_'.$slot);

            if (blank($recorded)) {
                continue;
            }

            $distance = $this->colorCompare->colorDistance($recorded, $color);

            if ($distance !== null && $distance >= $filters->colorTolerance->distanceFor($slot)) {
                return false;
            }
        }

        return true;
    }
}
