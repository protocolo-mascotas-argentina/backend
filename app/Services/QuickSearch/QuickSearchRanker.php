<?php

namespace App\Services\QuickSearch;

use App\Enums\PetPostKind;
use App\Enums\QuickSearchIntent;
use App\Models\Breed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPhotoEmbedding;
use App\Models\PetSearchDocument;
use App\Models\QuickSearch;
use App\Models\SeenPet;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\Process\Color\ColorCompare;
use App\Services\Process\PetCompare\PetCompare;
use App\Settings\QuickSearchSettings;
use App\Utils\Enums\Collar;
use App\Utils\Enums\IdTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Tags\Tag;

/**
 * Ranks the indexed posts for one "Búsqueda rápida".
 *
 * Only species, kind of post, the date window and the outer geofence (twice
 * the radius) filter; everything else ranks. Each result is scored on up to
 * six signals — the traits read from the text (and photo) scored by the
 * matching engine, text similarity, distance, closeness in time, photo
 * similarity and matching accessories — weighted by {@see QuickSearchSettings}. A signal a result has
 * no data for is left out rather than counted against it, the same rule the
 * matching engine follows for missing traits.
 */
class QuickSearchRanker
{
    /** Days a found or seen post may predate the reported loss and still count. */
    private const DAYS_BEFORE_LOSS = 2;

    /** How far back a lost post may go before the found or seen date. */
    private const LOST_LOOKBACK_DAYS = 60;

    private const EXPAND_DAYS = 30;

    private const COLOR_CHIP_DISTANCE = 25;

    private const VIEWER_SCALE_KM = 50;

    public function __construct(
        private PetCompare $petCompare,
        private ColorCompare $colorCompare,
        private QuickSearchVocabulary $vocabulary,
        private QuickSearchSettings $settings,
    ) {}

    /**
     * @return Collection<int, array{document: PetSearchDocument, post: LostPet|FoundPet|SeenPet, pet: Pet, score: float, distance_km: ?float, reasons: array<int, string>}>
     */
    public function rank(QuickSearch $search, RankOptions $options = new RankOptions): Collection
    {
        $parsed = $search->parsedQuery()->completedWith($search->image_attributes ?? []);
        $kinds = $options->kinds ?? $parsed->searchedKinds();
        $center = $search->center_lat !== null && $search->center_lng !== null
            ? ['lat' => (float) $search->center_lat, 'lng' => (float) $search->center_lng]
            : null;
        $radius = $center === null ? null : ($options->radiusKm ?? (float) $search->radius_km) * ($options->expand ? 2 : 1);

        $documents = $this->candidates($search, $parsed, $kinds, $center, $radius, $options->expand);

        if ($documents->isEmpty()) {
            return collect();
        }

        $pets = Pet::query()->with('tags')->whereIn('id', $documents->pluck('pet_id'))->get()->keyBy('id');
        $photoVectors = $this->photoVectors($search, $documents->pluck('pet_id')->all());
        $queryVector = $search->queryVectorValues();
        $imageVector = $search->imageVectorValues();
        $breedId = $this->breedId($parsed);
        $tags = $this->tagsFor($parsed);

        $scored = $documents
            ->map(function (PetSearchDocument $document) use ($pets, $parsed, $center, $radius, $options, $queryVector, $imageVector, $photoVectors, $breedId, $tags): ?array {
                $pet = $pets->get($document->pet_id);

                if ($pet === null) {
                    return null;
                }

                $distance = $this->distance($document, $center ?? ($options->viewerLat !== null && $options->viewerLng !== null
                    ? ['lat' => $options->viewerLat, 'lng' => $options->viewerLng]
                    : null));

                if ($center !== null && ($distance === null || $distance > $radius * 2)) {
                    return null;
                }

                $photo = $imageVector === null ? null : $this->bestPhoto($imageVector, $photoVectors[$document->pet_id] ?? []);

                $signals = [
                    'attributes' => $parsed->describesAnimal() || $tags->isNotEmpty() ? $this->attributeScore($parsed, $pet, $breedId, $tags) : null,
                    'text' => $queryVector !== null && $document->hasCurrentVector()
                        ? $this->scale(VectorCodec::cosine($queryVector, $document->vectorValues() ?? []), 'text')
                        : null,
                    'distance' => $distance === null ? null : max(0.0, 1 - $distance / ($center !== null ? $radius * 2 : self::VIEWER_SCALE_KM)),
                    'recency' => $this->recencyScore($document->occurred_at, $parsed->eventDate),
                    'photo' => $photo === null ? null : $this->scale($photo, 'photo'),
                    'accessories' => $this->accessories($parsed, $pet, $document)['score'],
                ];

                return [
                    'document' => $document,
                    'pet' => $pet,
                    'score' => $this->combine($signals),
                    'distance_km' => $distance,
                    'reasons' => $this->reasons($parsed, $pet, $document, $distance, $photo, $breedId),
                ];
            })
            ->filter()
            ->sortByDesc('score')
            ->take(max(1, (int) config('biz.quick_search.max_results', 24)))
            ->values();

        return $this->attachPosts($scored);
    }

    /**
     * @param  array<int, PetPostKind>  $kinds
     * @param  array{lat: float, lng: float}|null  $center
     * @return EloquentCollection<int, PetSearchDocument>
     */
    private function candidates(QuickSearch $search, ParsedQuery $parsed, array $kinds, ?array $center, ?float $radius, bool $expand): EloquentCollection
    {
        $query = PetSearchDocument::query()
            ->whereIn('kind', array_map(fn (PetPostKind $kind): string => $kind->value, $kinds))
            ->where(fn (Builder $owner) => $owner->whereNull('user_id')->orWhere('user_id', '!=', $search->user_id));

        if ($parsed->species !== null) {
            $query->where('species', $parsed->species);
        }

        $this->applyDateWindow($query, $parsed, $expand);

        if ($center !== null && $radius !== null) {
            $reach = $radius * 2;
            $latDelta = $reach / 111.0;
            $lngDelta = $reach / max(1.0, 111.0 * cos(deg2rad($center['lat'])));

            $query->whereBetween('lat', [$center['lat'] - $latDelta, $center['lat'] + $latDelta])
                ->whereBetween('lng', [$center['lng'] - $lngDelta, $center['lng'] + $lngDelta]);
        }

        return $query
            ->orderByDesc('occurred_at')
            ->limit(max(1, (int) config('biz.quick_search.max_candidates', 600)))
            ->get();
    }

    /**
     * A family looks forward from the day their pet went missing; someone who
     * found or saw an animal looks back for the families that lost one.
     *
     * @param  Builder<PetSearchDocument>  $query
     */
    private function applyDateWindow(Builder $query, ParsedQuery $parsed, bool $expand): void
    {
        $date = $parsed->eventDate;

        if ($date === null || $parsed->intent === null) {
            return;
        }

        $extra = $expand ? self::EXPAND_DAYS : 0;

        if ($parsed->intent === QuickSearchIntent::Lost) {
            $query->where('occurred_at', '>=', $date->copy()->subDays(self::DAYS_BEFORE_LOSS + $extra));

            return;
        }

        $query->whereBetween('occurred_at', [
            $date->copy()->subDays(self::LOST_LOOKBACK_DAYS + $extra),
            $date->copy()->addDays(self::DAYS_BEFORE_LOSS + 1)->endOfDay(),
        ]);
    }

    /**
     * @param  array<int, int>  $petIds
     * @return array<int, array<int, array<int, float>>>
     */
    private function photoVectors(QuickSearch $search, array $petIds): array
    {
        if ($search->image_vector === null || $petIds === []) {
            return [];
        }

        $vectors = [];

        PetPhotoEmbedding::query()
            ->where('model', (string) config('biz.photo_similarity.embedding_model'))
            ->where('pet_visible', true)
            ->whereNotNull('vector')
            ->whereIn('pet_id', $petIds)
            ->get(['id', 'pet_id', 'vector'])
            ->each(function (PetPhotoEmbedding $embedding) use (&$vectors): void {
                $vectors[$embedding->pet_id][] = $embedding->vectorValues();
            });

        return $vectors;
    }

    /**
     * @param  array<int, float>  $vector
     * @param  array<int, array<int, float>>  $candidates
     */
    private function bestPhoto(array $vector, array $candidates): ?float
    {
        if ($candidates === []) {
            return null;
        }

        return max(array_map(fn (array $candidate): float => VectorCodec::cosine($vector, $candidate), $candidates));
    }

    /**
     * The traits the user described, and the tags their marks name, scored by
     * the matching engine against
     * the pet as if the search were one more post: a shared rare tag weighs as
     * much here as it does between two posts. What the user did not say
     * is copied from the pet so it neither helps nor hurts. Null when none of
     * the described traits was recorded on the pet.
     */
    private function attributeScore(ParsedQuery $parsed, Pet $pet, ?int $breedId, EloquentCollection $tags): ?float
    {
        $pseudo = new Pet([
            'species' => $pet->species,
            'gender' => $parsed->gender !== null && filled($pet->gender) ? $parsed->gender : $pet->gender,
            'size' => $parsed->size,
            'coat_length' => $parsed->coatLength,
            'coat_color_1' => $parsed->coatColors[0] ?? null,
            'coat_color_2' => $parsed->coatColors[1] ?? null,
            'coat_color_3' => $parsed->coatColors[2] ?? null,
            'breed_id' => $breedId,
        ]);
        $pseudo->setRelation('tags', $tags);

        $score = $this->petCompare->getScore($pseudo, $pet);

        if ($this->petCompare->getApplicableWeight() <= 1) {
            return null;
        }

        return min(1.0, $this->petCompare->getMatchPercentage($score) / 100);
    }

    /**
     * Accessories only ever lift a result: a collar falls off, gets removed
     * or is never written down, so a pet without the one described is not
     * held against. A collar of another colour is left out the same way.
     *
     * On lost and found posts the colour still scores but is never named: a
     * reason that says "Collar rojo" would let anyone learn the colour the
     * family keeps for verifying a claim by searching each one in turn.
     *
     * @return array{score: ?float, reasons: array<int, string>}
     */
    private function accessories(ParsedQuery $parsed, Pet $pet, PetSearchDocument $document): array
    {
        if (! $parsed->mentionsAccessories()) {
            return ['score' => null, 'reasons' => []];
        }

        $score = null;
        $reasons = [];

        if (($parsed->collar === true || $parsed->collarColor !== null) && $pet->collar === Collar::YES->value) {
            $distance = $parsed->collarColor !== null && filled($pet->collar_color)
                ? $this->colorCompare->colorDistance($parsed->collarColor, $pet->collar_color)
                : null;

            if ($distance !== null && $distance < self::COLOR_CHIP_DISTANCE) {
                $score = 1.0;
                $reasons[] = $document->kind === PetPostKind::Seen
                    ? trim('Collar '.($this->vocabulary->color($pet->collar_color) ?? ''))
                    : 'Con collar';
            } elseif ($distance === null) {
                $score = 0.7;
                $reasons[] = 'Con collar';
            }
        }

        if ($parsed->idtag === true && $pet->idtag === IdTag::YES->value) {
            $score = 1.0;
            $reasons[] = 'Con chapita';
        }

        return ['score' => $score, 'reasons' => $reasons];
    }

    private function recencyScore(?Carbon $occurredAt, ?Carbon $eventDate): ?float
    {
        if ($occurredAt === null) {
            return null;
        }

        if ($eventDate !== null) {
            return exp(-abs($occurredAt->diffInDays($eventDate)) / 14);
        }

        return exp(-max(0.0, $occurredAt->diffInDays(now())) / 30);
    }

    /**
     * @param  array{lat: float, lng: float}|null  $from
     */
    private function distance(PetSearchDocument $document, ?array $from): ?float
    {
        if ($from === null || $document->lat === null || $document->lng === null) {
            return null;
        }

        return PlaceResolver::haversineKm($from['lat'], $from['lng'], (float) $document->lat, (float) $document->lng);
    }

    /**
     * @param  array<string, float|null>  $signals
     */
    private function combine(array $signals): float
    {
        $weights = $this->settings->weights();
        $total = 0.0;
        $weight = 0;

        foreach ($signals as $name => $value) {
            if ($value === null || ($weights[$name] ?? 0) <= 0) {
                continue;
            }

            $total += $value * $weights[$name];
            $weight += $weights[$name];
        }

        return $weight === 0 ? 0.0 : round($total / $weight, 4);
    }

    private function scale(float $cosine, string $signal): float
    {
        $floor = (float) config("biz.quick_search.{$signal}_similarity_floor");
        $ceiling = (float) config("biz.quick_search.{$signal}_similarity_ceiling");

        if ($ceiling <= $floor) {
            return max(0.0, min(1.0, $cosine));
        }

        return max(0.0, min(1.0, ($cosine - $floor) / ($ceiling - $floor)));
    }

    /**
     * The existing tags the user's marks name ("barbilla blanca" is the tag
     * `barbilla-blanca`). Matched word by word, so "le falta un diente" can
     * still reach a tag written "falta-diente".
     *
     * @return EloquentCollection<int, Tag>
     */
    private function tagsFor(ParsedQuery $parsed): EloquentCollection
    {
        if ($parsed->marks === []) {
            return new EloquentCollection;
        }

        return Tag::query()->get()->filter(function (Tag $tag) use ($parsed): bool {
            $words = $this->significantWords($this->vocabulary->tag((string) $tag->name));

            if ($words === []) {
                return false;
            }

            foreach ($parsed->marks as $mark) {
                $markWords = $this->significantWords($mark);

                if ($markWords !== [] && array_diff($words, $markWords) === []) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * @return array<int, string>
     */
    private function significantWords(string $text): array
    {
        return array_values(array_filter(
            explode(' ', QueryParser::normalize($text)),
            fn (string $word): bool => mb_strlen($word) >= 4 || in_array($word, ['ojo', 'pie', 'cola'], true)
        ));
    }

    private function breedId(ParsedQuery $parsed): ?int
    {
        if ($parsed->breed === null || in_array(mb_strtolower($parsed->breed), ['mestizo', 'mestiza', 'sin raza'], true)) {
            return null;
        }

        $breed = Breed::query()
            ->when($parsed->species !== null, fn (Builder $query) => $query->where('species', $parsed->species))
            ->where(fn (Builder $query) => $query->where('name', 'like', $parsed->breed.'%')->orWhere('alt_name', 'like', '%'.$parsed->breed.'%'))
            ->orderByDesc('popularity')
            ->first();

        return $breed?->resolved()->getKey();
    }

    /**
     * Why a result came up, in a few words each. No score is ever shown.
     *
     * @return array<int, string>
     */
    private function reasons(ParsedQuery $parsed, Pet $pet, PetSearchDocument $document, ?float $distance, ?float $photo, ?int $breedId): array
    {
        $reasons = [];

        if ($photo !== null && $photo >= (float) config('biz.photo_lookup.min_score', 0.70)) {
            $reasons[] = 'Parecido en foto';
        }

        foreach ($this->sharedMarks($parsed->marks, $document) as $mark) {
            $reasons[] = ucfirst($mark);
        }

        array_push($reasons, ...$this->accessories($parsed, $pet, $document)['reasons']);

        $color = $this->sharedColor($parsed->coatColors, [$pet->coat_color_1, $pet->coat_color_2, $pet->coat_color_3]);

        if ($color !== null) {
            $reasons[] = 'Color '.$color;
        }

        if ($parsed->size !== null && $pet->size !== null && abs((int) $pet->size - $parsed->size) <= 1) {
            $reasons[] = (int) $pet->size === $parsed->size ? ucfirst((string) $this->vocabulary->size($pet->size)) : 'Porte parecido';
        }

        if ($parsed->gender !== null && $pet->gender === $parsed->gender) {
            $reasons[] = ucfirst((string) $this->vocabulary->gender($pet->gender));
        }

        if ($breedId !== null && (int) $pet->breed_id === $breedId) {
            $reasons[] = 'Raza '.mb_strtolower((string) $pet->breed);
        }

        if ($distance !== null) {
            $reasons[] = $distance < 1
                ? 'A menos de 1 km'
                : 'A '.number_format($distance, $distance < 10 ? 1 : 0, ',', '.').' km';
        }

        $when = $this->when($document->occurred_at, $parsed->eventDate);

        if ($when !== null) {
            $reasons[] = $when;
        }

        return array_values(collect($reasons)->unique(fn (string $reason): string => QueryParser::normalize($reason))->all());
    }

    /**
     * @param  array<int, string>  $wanted
     * @param  array<int, string|null>  $recorded
     */
    private function sharedColor(array $wanted, array $recorded): ?string
    {
        foreach ($wanted as $color) {
            foreach (array_filter($recorded) as $candidate) {
                $distance = $this->colorCompare->colorDistance($color, $candidate);

                if ($distance !== null && $distance < self::COLOR_CHIP_DISTANCE) {
                    return $this->vocabulary->color($candidate) ?? $this->vocabulary->color($color);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $marks
     * @return array<int, string>
     */
    private function sharedMarks(array $marks, PetSearchDocument $document): array
    {
        if ($marks === []) {
            return [];
        }

        $haystack = ' '.preg_replace('/[^a-z0-9 ]+/', ' ', QueryParser::normalize($document->body.' '.implode(' ', $document->marks ?? []))).' ';

        return collect($marks)
            ->filter(function (string $mark) use ($haystack): bool {
                $words = $this->significantWords($mark);

                return $words !== [] && collect($words)->every(fn (string $word): bool => str_contains($haystack, ' '.$word.' '));
            })
            ->take(3)
            ->values()
            ->all();
    }

    private function when(?Carbon $occurredAt, ?Carbon $eventDate): ?string
    {
        if ($occurredAt === null) {
            return null;
        }

        if ($eventDate === null) {
            $days = (int) $occurredAt->copy()->startOfDay()->diffInDays(now()->startOfDay());

            return match (true) {
                $days <= 0 => 'Hoy',
                $days === 1 => 'Ayer',
                default => "Hace {$days} días",
            };
        }

        $days = (int) $eventDate->copy()->startOfDay()->diffInDays($occurredAt->copy()->startOfDay(), false);

        return match (true) {
            $days === 0 => 'Mismo día',
            $days === 1 => '1 día después',
            $days > 1 => "{$days} días después",
            $days === -1 => '1 día antes',
            default => abs($days).' días antes',
        };
    }

    /**
     * @param  Collection<int, array{document: PetSearchDocument, pet: Pet, score: float, distance_km: ?float, reasons: array<int, string>}>  $scored
     * @return Collection<int, array{document: PetSearchDocument, post: LostPet|FoundPet|SeenPet, pet: Pet, score: float, distance_km: ?float, reasons: array<int, string>}>
     */
    private function attachPosts(Collection $scored): Collection
    {
        /** @var array<string, Model> $posts */
        $posts = [];

        foreach ($scored->groupBy(fn (array $result): string => $result['document']->kind->value) as $kind => $group) {
            $found = PetPostKind::from((string) $kind)->modelClass()::query()
                ->whereIn('id', $group->map(fn (array $result): int => $result['document']->post_id))
                ->with(['location', 'petable.media'])
                ->get();

            $found->each(function (Model $post) use (&$posts, $kind): void {
                $posts[$kind.':'.$post->getKey()] = $post;
            });
        }

        $results = [];

        foreach ($scored as $result) {
            $post = $posts[$result['document']->kind->value.':'.$result['document']->post_id] ?? null;

            if ($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet) {
                $results[] = [
                    'document' => $result['document'],
                    'post' => $post,
                    'pet' => $result['pet'],
                    'score' => $result['score'],
                    'distance_km' => $result['distance_km'],
                    'reasons' => $result['reasons'],
                ];
            }
        }

        return collect($results);
    }
}
