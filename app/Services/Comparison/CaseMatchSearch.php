<?php

namespace App\Services\Comparison;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Process\Geo\BoundingBox;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\PetCompare\PetCompare;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Scores a case that isn't ours (a partner's document, an AI agent's
 * description) against our active cases of the opposite kind. A lost pet is
 * compared with what was found or seen; anything found or seen with what was
 * lost. Only candidates at or above 80% of the match threshold (the
 * percentage gate that decides what people are shown) come back, at most 20,
 * best score first with a small bonus for being close in time and place. The
 * comparison threshold doesn't apply: it gates the raw score, which a
 * description with few traits can never reach.
 *
 * Who may be a candidate is the caller's call: each passes a scope that
 * narrows the posts to its audience.
 */
class CaseMatchSearch
{
    public const int MAX_CANDIDATES = 20;

    /**
     * Candidates scored per kind, closest in time to the outside case first:
     * a busy area holds more active posts than this, and the newest ones
     * mustn't be the ones left out.
     */
    private const int CANDIDATE_POOL = 500;

    /**
     * Share of the match threshold an outside case must reach, as found posts
     * use for pairs worth checking. A description carries few traits, so one
     * colour listed differently would otherwise drop a real match.
     */
    private const float THRESHOLD_SHARE = 0.8;

    /**
     * Ordering only: the engine's score ignores how far apart in time two
     * cases are, so a dog found 600 m away two days later ranked under posts
     * from years ago. Up to these points are added for the sort, fading to
     * nothing over the window; the score shown stays the engine's.
     */
    private const float RECENCY_BONUS = 10.0;

    private const int RECENCY_WINDOW_DAYS = 90;

    private const float NEARNESS_BONUS = 5.0;

    /**
     * Engine criteria by the column that feeds them. A criterion whose column
     * the outside pet leaves empty is skipped rather than scored as a miss.
     */
    public const array CRITERIA = [
        'breed_id' => 'breed_id',
        'size' => 'size',
        'date_of_birth' => 'age',
        'coat_color_1' => 'coat_colors',
        'eyes_color' => 'eyes_color',
        'coat_length' => 'coat_length',
        'tail_length' => 'tail_length',
        'is_neutered' => 'neutered',
        'collar' => 'collar',
        'collar_color' => 'collar_color',
        'idtag' => 'idtag',
    ];

    public function __construct(
        private PetCompare $compare,
        private DistanceCalc $distance,
        private MatchingSettings $settings,
    ) {}

    /**
     * @param  Pet  $query  the outside pet as an unsaved model, so the engine scores it like one of ours
     * @param  array{lat?: float|null, lng?: float|null, state?: string|null}  $location  coordinates, or else the province
     * @param  Closure(Builder<LostPet|FoundPet|SeenPet>): mixed  $scope
     * @return Collection<int, array{post: LostPet|FoundPet|SeenPet, score: int, physical: int, distance_km: float|null, days_apart: int}>
     */
    public function search(PetPostKind $kind, Pet $query, Carbon $date, array $location, Closure $scope): Collection
    {
        $compare = $this->compare->skipping(self::missingCriteria($query));

        return $this->candidates($kind, (string) $query->species, $date, $location, $scope)
            ->map(fn (LostPet|FoundPet|SeenPet $post): ?array => $this->score($compare, $kind, $query, $date, $location, $post))
            ->filter()
            ->sortByDesc(fn (array $match): float => $this->rank($match))
            ->take(self::MAX_CANDIDATES)
            ->values();
    }

    /**
     * Engine criteria the outside pet can't speak to, to skip rather than
     * score as misses.
     *
     * @return list<string>
     */
    public static function missingCriteria(Pet $query): array
    {
        return array_values(array_filter(
            self::CRITERIA,
            fn (string $criterion, string $column): bool => $query->getAttribute($column) === null || $query->getAttribute($column) === '',
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /**
     * The score plus the proximity bonus, for ordering.
     *
     * @param  array{score: int, distance_km: float|null, days_apart: int}  $match
     */
    private function rank(array $match): float
    {
        $recency = self::RECENCY_BONUS * max(0, 1 - $match['days_apart'] / self::RECENCY_WINDOW_DAYS);
        $nearness = $match['distance_km'] === null ? 0 : self::NEARNESS_BONUS * max(0, 1 - $match['distance_km'] / FoundPetScanner::DEFAULT_RADIUS);

        return $match['score'] + $recency + $nearness;
    }

    /**
     * @param  array{lat?: float|null, lng?: float|null, state?: string|null}  $location
     * @param  Closure(Builder<LostPet|FoundPet|SeenPet>): mixed  $scope
     * @return Collection<int, LostPet|FoundPet|SeenPet>
     */
    private function candidates(PetPostKind $kind, string $species, Carbon $date, array $location, Closure $scope): Collection
    {
        $models = $kind === PetPostKind::Lost ? [FoundPet::class, SeenPet::class] : [LostPet::class];

        return collect($models)->flatMap(fn (string $model): Collection => $model::query()
            ->tap($scope)
            ->where('status', PostStatus::ACTIVE->value)
            ->whereHasMorph('petable', [Pet::class], fn (Builder $pet) => $pet->where('species', $species))
            ->where(
                (new $model)->kind()->dateColumn(),
                $kind === PetPostKind::Lost ? '>=' : '<=',
                $date->toDateString(),
            )
            ->whereHas('location', fn (Builder $query) => $this->near($query, $location))
            ->orderBy((new $model)->kind()->dateColumn(), $kind === PetPostKind::Lost ? 'asc' : 'desc')
            ->with(['petable.tags', 'location'])
            ->limit(self::CANDIDATE_POOL)
            ->get());
    }

    /**
     * Within the scanner's radius when coordinates came; otherwise in the same
     * province.
     *
     * @param  Builder<Location>  $query
     * @param  array{lat?: float|null, lng?: float|null, state?: string|null}  $location
     */
    private function near(Builder $query, array $location): void
    {
        if (isset($location['lat'], $location['lng'])) {
            BoundingBox::around($location['lat'], $location['lng'], FoundPetScanner::DEFAULT_RADIUS)->constrain($query);

            return;
        }

        $query->where('state', $location['state'] ?? null);
    }

    /**
     * @param  array{lat?: float|null, lng?: float|null, state?: string|null}  $location
     * @return array{post: LostPet|FoundPet|SeenPet, score: int, physical: int, distance_km: float|null, days_apart: int}|null
     */
    private function score(PetCompare $compare, PetPostKind $kind, Pet $query, Carbon $date, array $location, LostPet|FoundPet|SeenPet $post): ?array
    {
        $ours = $post->petable;

        if (! $ours instanceof Pet) {
            return null;
        }

        $distance = isset($location['lat'], $location['lng']) && $post->location->lat !== null
            ? round((float) $this->distance->calculate($location['lat'], $location['lng'], $post->location->lat, $post->location->lng), 1)
            : null;

        if ($distance !== null && $distance > FoundPetScanner::DEFAULT_RADIUS) {
            return null;
        }

        [$lost, $other] = $kind === PetPostKind::Lost ? [$query, $ours] : [$ours, $query];

        $score = (int) $compare->getMatchPercentage($compare->getScore($lost, $other, $distance, FoundPetScanner::DEFAULT_RADIUS));

        if ($score < $this->settings->matchThreshold * self::THRESHOLD_SHARE) {
            return null;
        }

        return [
            'post' => $post,
            'score' => min(100, $score),
            'physical' => min(100, (int) $compare->getMatchPercentage($compare->getScore($lost, $other))),
            'distance_km' => $distance,
            'days_apart' => (int) abs($date->diffInDays($post->{$post->kind()->dateColumn()})),
        ];
    }
}
