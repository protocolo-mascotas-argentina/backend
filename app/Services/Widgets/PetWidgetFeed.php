<?php

namespace App\Services\Widgets;

use App\Contracts\PetPost;
use App\Models\Location;
use App\Models\Pet;
use App\Services\Process\Geo\DistanceCalc;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The embeddable pet widgets — nearby lost, nearby found, reunions, festive —
 * are one feed seen through four {@see PetWidgetSpec}s. This builds it: recent
 * posts of the requested kind, narrowed to the viewer's radius when the browser
 * shared a position, nearest first, in the row shape the widget scripts read.
 *
 * Third-party sites embed these, so the row shape is a published contract: keep
 * every key present even when a given widget's own view ignores it.
 */
class PetWidgetFeed
{
    public function __construct(private DistanceCalc $distanceCalc) {}

    public function respond(PetWidgetSpec $spec, Request $request): JsonResponse
    {
        $latitude = $this->coordinate($request->get('latitude'));
        $longitude = $this->coordinate($request->get('longitude'));

        $pets = $this->rows($spec, $latitude, $longitude);

        logger()->info("{$spec->label} Widget: {$pets->count()} records");

        return response()->json([
            'success' => true,
            'radius' => $spec->radiusKm,
            'pets' => $pets->toArray(),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(PetWidgetSpec $spec, ?float $latitude, ?float $longitude): Collection
    {
        $posts = $this->query($spec, $latitude, $longitude)->get();

        $rows = $posts->map(function (Model $post) use ($spec, $latitude, $longitude): array {
            /** @var PetPost&Model $post */
            return $this->row($post, $spec, $latitude, $longitude);
        });

        return $this->located($latitude, $longitude)
            ? $rows->sortBy('distance')->values()
            : $rows->values();
    }

    /**
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    private function query(PetWidgetSpec $spec, ?float $latitude, ?float $longitude): Builder
    {
        $model = $spec->kind->modelClass();

        $query = $model::query()
            ->with('petable', 'location')
            ->where('status', $spec->status->value)
            ->where($spec->kind->dateColumn(), '>=', Carbon::now()->subDays(PetWidgetSpec::RECENT_DAYS))
            ->orderBy($spec->orderColumn(), 'desc')
            ->limit(PetWidgetSpec::LIMIT);

        $spec->constrain($query);

        if ($this->located($latitude, $longitude)) {
            $query->whereHas('location', function (Builder $location) use ($latitude, $longitude, $spec): void {
                /** @var Builder<Location> $location */
                $location->geofence($latitude, $longitude, 0, $spec->radiusKm);
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(PetPost&Model $post, PetWidgetSpec $spec, ?float $latitude, ?float $longitude): array
    {
        $pet = $this->pet($post);
        $name = $post->getAttribute('pet_name') ?? 'S/N';
        $petLatitude = (float) ($post->location->lat ?? 0);
        $petLongitude = (float) ($post->location->lng ?? 0);

        return [
            'id' => $post->getKey(),
            'post_id' => $post->getAttribute('petable_id'),
            'name' => $name,
            'status' => $spec->kind->value,
            'details' => $pet?->getGenderEmoji().' '.$pet?->getGenderText(),
            'latitude' => $petLatitude,
            'longitude' => $petLongitude,
            'picture' => $post->getPictureURL(),
            'thumbnail' => $post->getThumbnailURL(),
            'collarDescription' => $pet?->collar === 'Y' ? ($pet->viewedThrough($post)->publicCollarDescription() ?? '') : '',
            'link' => route('pet.profile', $post->getAttribute('petable_id')),
            'description' => $this->description($pet, $spec, $name),
            'area' => $post->location->friendly_area ?? null,
            'distance' => $this->distance($latitude, $longitude, $petLatitude, $petLongitude),
            'runtime' => (int) $post->occurredAt()?->diffInDays(),
        ];
    }

    private function pet(PetPost&Model $post): ?Pet
    {
        $pet = $post->getRelationValue('petable');

        return $pet instanceof Pet ? $pet : null;
    }

    /**
     * A reunion tells its own story; every other widget shows what the pet looks
     * like.
     */
    private function description(?Pet $pet, PetWidgetSpec $spec, string $name): ?string
    {
        if ($spec->status === PostStatus::REUNITED) {
            return $name.' ya está con su familia.';
        }

        return $pet?->description;
    }

    private function distance(?float $latitude, ?float $longitude, float $petLatitude, float $petLongitude): ?float
    {
        if (! $this->located($latitude, $longitude)) {
            return null;
        }

        return round($this->distanceCalc->calculate($latitude, $longitude, $petLatitude, $petLongitude), 2);
    }

    private function located(?float $latitude, ?float $longitude): bool
    {
        return $latitude !== null && $longitude !== null;
    }

    /**
     * A browser that could not get a fix sends nothing, an empty string, or a
     * literal zero. None of those is a place in Argentina, so all three mean
     * "the viewer is not located" and the widget falls back to nationwide.
     */
    private function coordinate(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        return ((float) $value) === 0.0 ? null : (float) $value;
    }
}
