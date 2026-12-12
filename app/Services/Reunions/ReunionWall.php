<?php

namespace App\Services\Reunions;

use App\Enums\ReunionReactionKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\ReunionReaction;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The community reunions wall: every reunion families told us about, whether
 * or not the site had a hand in it.
 *
 * A card stands on a ReunitedPet when the family filled the reunion form, or
 * on the lost / found post an operator marked as reunited without one. Two
 * such posts tied by a MatchCase are the same reunion and show as one card.
 * Seen posts never make a card: there is no family timeline behind them.
 *
 * Reunions the family says started with a match here lead the wall, newest
 * first, and the rest follow by date.
 *
 * The wall is listed from a light index (dates, species, province) and only
 * the current page is hydrated with photos, testimonials and reactions.
 *
 * @phpstan-type WallEntry array{type: string, id: int, species: ?string, province: ?string, sortAt: ?CarbonInterface, timeline: ReunionTimeline, source: ?string, hidden: bool, hasStory: bool}
 * @phpstan-type WallFilters array{species?: ?string, province?: ?string, long?: bool, stories?: bool}
 */
class ReunionWall
{
    public const TYPE_REUNION = 'reunion';

    public const TYPE_LOST = 'lost';

    public const TYPE_FOUND = 'found';

    public const SOURCE_MISION_MASCOTA = 'mision_mascota';

    private const STATS_CACHE_KEY = 'reunions-wall:stats';

    /**
     * @var Collection<int, WallEntry>|null
     */
    private ?Collection $entries = null;

    /**
     * @var array<string, class-string<Model>>
     */
    private const SUBJECTS = [
        self::TYPE_REUNION => ReunitedPet::class,
        self::TYPE_LOST => LostPet::class,
        self::TYPE_FOUND => FoundPet::class,
    ];

    /**
     * @param  WallFilters  $filters
     * @return LengthAwarePaginator<int, ReunionCard>
     */
    public function page(array $filters, int $page, ?User $viewer): LengthAwarePaginator
    {
        $entries = $this->visibleEntries($filters);
        $perPage = (int) config('biz.reunited.wall.per_page');

        $slice = $entries->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $this->hydrate($slice, $viewer),
            $entries->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );
    }

    /**
     * Provinces with at least one visible card, for the filter.
     *
     * @return array<int, string>
     */
    public function provinces(): array
    {
        return $this->visibleEntries([])
            ->pluck('province')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Community figures for the top band. Each insight is null until enough
     * reunions back it; hidden cards still count, anonymously.
     *
     * @return array{total: int, longSearches: int, medianDays: ?int, withinWeekPct: ?int, sources: ?array<string, int>, earlyReport: ?array{early: int, late: int}, provinces: ?array<string, int>}
     */
    public function stats(): array
    {
        return Cache::remember(
            self::STATS_CACHE_KEY,
            (int) config('biz.reunited.wall.stats_ttl'),
            fn (): array => $this->computeStats($this->entries()),
        );
    }

    /**
     * Drop the memoized index and the cached figures after a card changes.
     */
    public function refresh(): void
    {
        $this->entries = null;
        Cache::forget(self::STATS_CACHE_KEY);
    }

    /**
     * The card subject behind a wall URL, hidden ones included so the owner
     * can bring a card back. Anything that never qualified is a 404.
     */
    public function resolve(string $type, int $id): ReunitedPet|LostPet|FoundPet
    {
        $entry = $this->entries()->first(fn (array $entry): bool => $entry['type'] === $type && $entry['id'] === $id);

        abort_if($entry === null, 404);

        return self::SUBJECTS[$type]::query()->findOrFail($id);
    }

    /**
     * The card subject that tells this pet's reunion, if it has one on the wall.
     */
    public function subjectForPet(Pet $pet): ReunitedPet|LostPet|FoundPet|null
    {
        $onWall = fn (string $type, int $id): bool => $this->entries()->contains(
            fn (array $entry): bool => $entry['type'] === $type && $entry['id'] === $id
        );

        foreach ([self::TYPE_LOST => $pet->lostPet, self::TYPE_FOUND => $pet->foundPet] as $type => $post) {
            if ($post === null) {
                continue;
            }

            if ($post->reunited_pet_id !== null && $onWall(self::TYPE_REUNION, $post->reunited_pet_id)) {
                return $post->reunitedPet;
            }

            if ($onWall($type, $post->id)) {
                return $post;
            }
        }

        return null;
    }

    public function typeOf(ReunitedPet|LostPet|FoundPet $subject): string
    {
        return (string) array_search($subject::class, self::SUBJECTS, true);
    }

    /**
     * Users who may hide or show the card: whoever owns the posts behind it.
     *
     * @return array<int, int>
     */
    public function ownerIds(ReunitedPet|LostPet|FoundPet $subject): array
    {
        if ($subject instanceof ReunitedPet) {
            return array_values(array_filter([$subject->lost?->user_id, $subject->found?->user_id]));
        }

        return $subject->user_id !== null ? [$subject->user_id] : [];
    }

    /**
     * The one person told about reaction milestones: the family when there is
     * a lost post, otherwise the finder.
     */
    public function notifiableOwner(ReunitedPet|LostPet|FoundPet $subject): ?User
    {
        if ($subject instanceof ReunitedPet) {
            return $subject->lost->user ?? $subject->found?->user;
        }

        return $subject->user;
    }

    public function petNameOf(ReunitedPet|LostPet|FoundPet $subject): string
    {
        if ($subject instanceof ReunitedPet) {
            return $subject->pet_name ?: ($subject->lost?->pet_name ?: ($subject->found?->pet_name ?: 'Sin nombre'));
        }

        return $subject->pet_name ?: 'Sin nombre';
    }

    /**
     * @param  WallFilters  $filters
     * @return Collection<int, WallEntry>
     */
    private function visibleEntries(array $filters): Collection
    {
        $longSearchDays = (int) config('biz.reunited.wall.long_search_days');

        $species = $filters['species'] ?? null;
        $province = $filters['province'] ?? null;
        $longOnly = $filters['long'] ?? false;
        $storiesOnly = $filters['stories'] ?? false;

        return $this->entries()
            ->filter(fn (array $entry): bool => ! $entry['hidden']
                && ($species === null || $entry['species'] === $species)
                && ($province === null || $entry['province'] === $province)
                && (! $longOnly || ($entry['timeline']->daysToReunion ?? -1) >= $longSearchDays)
                && (! $storiesOnly || $entry['hasStory']))
            ->sortBy([
                fn (array $a, array $b): int => $this->isOurs($b) <=> $this->isOurs($a),
                fn (array $a, array $b): int => ($b['sortAt']?->getTimestamp() ?? 0) <=> ($a['sortAt']?->getTimestamp() ?? 0),
            ])
            ->values();
    }

    /**
     * @param  WallEntry  $entry
     */
    private function isOurs(array $entry): bool
    {
        return $entry['source'] === self::SOURCE_MISION_MASCOTA;
    }

    /**
     * @return Collection<int, WallEntry>
     */
    private function entries(): Collection
    {
        return $this->entries ??= (function (): Collection {
            $postColumns = fn (string $dateColumn): array => ['id', 'species', 'pet_name', $dateColumn, 'reported_at', 'created_at', 'updated_at', 'reunited_at', 'location_id', 'user_id', 'reunited_pet_id', 'reunions_wall_hidden_at'];

            $reunions = ReunitedPet::query()
                ->where(fn (Builder $query) => $query->whereNotNull('lost_id')->orWhereNotNull('found_id'))
                ->with([
                    'lost' => fn ($query) => $query->select($postColumns('lost_at')),
                    'lost.location:id,state',
                    'found' => fn ($query) => $query->select($postColumns('found_at')),
                    'found.location:id,state',
                ])
                ->get(['id', 'species', 'reunited_at', 'source', 'lost_id', 'found_id', 'updated_at', 'reunions_wall_hidden_at']);

            $withStory = ReunitedPet::query()
                ->whereKey($reunions->modelKeys())
                ->whereNotNull('story')
                ->where('story', '<>', '')
                ->pluck('id')
                ->flip();

            $lostPosts = LostPet::query()
                ->where('status', PostStatus::REUNITED->value)
                ->whereNull('reunited_pet_id')
                ->with('location:id,state')
                ->get($postColumns('lost_at'));

            $foundPosts = FoundPet::query()
                ->where('status', PostStatus::REUNITED->value)
                ->whereNull('reunited_pet_id')
                ->with('location:id,state')
                ->get($postColumns('found_at'));

            $pairs = $this->matchedPairs($lostPosts, $foundPosts);

            $entries = collect();

            foreach ($reunions as $reunion) {
                $post = $reunion->lost ?? $reunion->found;

                $entries->push($this->entry(
                    self::TYPE_REUNION,
                    $reunion->id,
                    $post->species ?? $reunion->species,
                    $post?->location?->state,
                    $reunion->reunited_at ?? $reunion->updated_at,
                    $this->timelineFor($reunion->lost, $reunion->found, $reunion->reunited_at),
                    $reunion->source,
                    $reunion->isHiddenFromReunionsWall(),
                    $withStory->has($reunion->id),
                ));
            }

            foreach ($lostPosts as $lost) {
                $found = $pairs->get($lost->id);

                $entries->push($this->entry(
                    self::TYPE_LOST,
                    $lost->id,
                    $lost->species,
                    $lost->location?->state,
                    $lost->reunited_at ?? $lost->updated_at,
                    $this->timelineFor($lost, $found, $lost->reunited_at ?? $found?->reunited_at),
                    null,
                    $lost->isHiddenFromReunionsWall(),
                ));
            }

            $mergedFoundIds = $pairs->map(fn (FoundPet $found): int => $found->id)->values()->all();

            foreach ($foundPosts->whereNotIn('id', $mergedFoundIds) as $found) {
                $entries->push($this->entry(
                    self::TYPE_FOUND,
                    $found->id,
                    $found->species,
                    $found->location?->state,
                    $found->reunited_at ?? $found->updated_at,
                    $this->timelineFor(null, $found, $found->reunited_at),
                    null,
                    $found->isHiddenFromReunionsWall(),
                ));
            }

            return $entries;
        })();
    }

    /**
     * Reunited lost posts paired with the reunited found post a MatchCase ties
     * them to, keyed by lost post id.
     *
     * @param  EloquentCollection<int, LostPet>  $lostPosts
     * @param  EloquentCollection<int, FoundPet>  $foundPosts
     * @return Collection<int, FoundPet>
     */
    private function matchedPairs(EloquentCollection $lostPosts, EloquentCollection $foundPosts): Collection
    {
        if ($lostPosts->isEmpty() || $foundPosts->isEmpty()) {
            return collect();
        }

        $foundById = $foundPosts->keyBy('id');
        $pairs = collect();

        MatchCase::query()
            ->whereIn('lost_pet_id', $lostPosts->modelKeys())
            ->whereIn('found_pet_id', $foundPosts->modelKeys())
            ->get(['lost_pet_id', 'found_pet_id'])
            ->each(function (MatchCase $case) use ($pairs, $foundById): void {
                $alreadyPaired = $pairs->contains(fn (FoundPet $found): bool => $found->id === $case->found_pet_id);

                if (! $pairs->has($case->lost_pet_id) && ! $alreadyPaired) {
                    $pairs->put($case->lost_pet_id, $foundById->get($case->found_pet_id));
                }
            });

        return $pairs;
    }

    private function timelineFor(?LostPet $lost, ?FoundPet $found, ?CarbonInterface $reunitedAt): ReunionTimeline
    {
        return ReunionTimeline::make(
            $lost?->lost_at,
            $lost ? ($lost->reported_at ?? $lost->created_at) : null,
            $found?->found_at,
            $found ? ($found->reported_at ?? $found->created_at) : null,
            $reunitedAt,
        );
    }

    /**
     * @return WallEntry
     */
    private function entry(string $type, int $id, ?string $species, ?string $province, ?CarbonInterface $sortAt, ReunionTimeline $timeline, ?string $source, bool $hidden, bool $hasStory = false): array
    {
        return [
            'type' => $type,
            'id' => $id,
            'species' => $species,
            'province' => $province ? trim($province) : null,
            'sortAt' => $sortAt,
            'timeline' => $timeline,
            'source' => $source,
            'hidden' => $hidden,
            'hasStory' => $hasStory,
        ];
    }

    /**
     * @param  Collection<int, WallEntry>  $slice
     * @return Collection<int, ReunionCard>
     */
    private function hydrate(Collection $slice, ?User $viewer): Collection
    {
        $idsOf = fn (string $type): array => $slice->where('type', $type)->pluck('id')->all();

        $subjects = [
            self::TYPE_REUNION => ReunitedPet::query()
                ->with(['lost.location', 'lost.petable.media', 'found.location', 'found.petable.media', 'bridgedTestimonial'])
                ->findMany($idsOf(self::TYPE_REUNION))
                ->keyBy('id'),
            self::TYPE_LOST => LostPet::query()->with(['location', 'petable.media'])->findMany($idsOf(self::TYPE_LOST))->keyBy('id'),
            self::TYPE_FOUND => FoundPet::query()->with(['location', 'petable.media'])->findMany($idsOf(self::TYPE_FOUND))->keyBy('id'),
        ];

        [$counts, $mine] = $this->reactionsFor($slice, $viewer);

        return $slice
            ->map(function (array $entry) use ($subjects, $counts, $mine): ?ReunionCard {
                $subject = $subjects[$entry['type']]->get($entry['id']);

                if ($subject === null) {
                    return null;
                }

                $key = "{$entry['type']}-{$entry['id']}";

                return $this->card($entry, $subject, $counts[$key] ?? [], $mine[$key] ?? []);
            })
            ->filter()
            ->values();
    }

    /**
     * @param  WallEntry  $entry
     * @param  array<string, int>  $counts
     * @param  array<int, string>  $mine
     */
    private function card(array $entry, ReunitedPet|LostPet|FoundPet $subject, array $counts, array $mine): ReunionCard
    {
        $post = $subject instanceof ReunitedPet ? ($subject->lost ?? $subject->found) : $subject;

        $testimonial = $subject instanceof ReunitedPet ? $subject->bridgedTestimonial : null;
        $showTestimonial = $testimonial !== null && $testimonial->approved && $testimonial->consent && trim((string) $testimonial->public_message) !== '';

        $sources = (array) config('biz.reunited.sources', []);

        $gender = $subject instanceof ReunitedPet ? ($post->gender ?? $subject->gender) : $subject->gender;

        return new ReunionCard(
            type: $entry['type'],
            id: $entry['id'],
            petName: $this->petNameOf($subject),
            caseReference: $post?->petable?->reference(),
            speciesLabel: Species::tryFrom((string) $entry['species'])?->label(),
            genderLabel: Gender::tryFrom((string) $gender)?->label(),
            photoUrl: $post?->getThumbnailURL(),
            city: $post?->location?->city ? trim($post->location->city) : null,
            province: $entry['province'],
            reunitedAt: $subject->reunited_at,
            sourceLabel: $entry['source'] !== null ? ($sources[$entry['source']] ?? null) : null,
            viaMisionMascota: $this->isOurs($entry),
            testimonial: $showTestimonial ? trim($testimonial->public_message) : null,
            testimonialAuthor: $showTestimonial ? $testimonial->person_name : null,
            story: $subject instanceof ReunitedPet && trim((string) $subject->story) !== '' ? trim($subject->story) : null,
            acknowledgements: $subject instanceof ReunitedPet && trim((string) $subject->acknowledgements) !== '' ? trim($subject->acknowledgements) : null,
            timeline: $entry['timeline'],
            reactions: array_merge(
                array_fill_keys(array_column(ReunionReactionKind::cases(), 'value'), 0),
                $counts,
            ),
            myReactions: $mine,
        );
    }

    /**
     * Reaction counts per card and the kinds the viewer already left.
     *
     * @param  Collection<int, WallEntry>  $slice
     * @return array{0: array<string, array<string, int>>, 1: array<string, array<int, string>>}
     */
    private function reactionsFor(Collection $slice, ?User $viewer): array
    {
        if ($slice->isEmpty()) {
            return [[], []];
        }

        $typeByClass = array_flip(self::SUBJECTS);

        $reactions = ReunionReaction::query()
            ->where(function (Builder $query) use ($slice): void {
                foreach ($slice->groupBy('type') as $type => $entries) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->where('reactable_type', self::SUBJECTS[$type])
                        ->whereIn('reactable_id', $entries->pluck('id')));
                }
            })
            ->get(['user_id', 'reactable_type', 'reactable_id', 'kind']);

        $counts = [];
        $mine = [];

        foreach ($reactions as $reaction) {
            $key = $typeByClass[$reaction->reactable_type].'-'.$reaction->reactable_id;
            $kind = $reaction->kind->value;

            $counts[$key][$kind] = ($counts[$key][$kind] ?? 0) + 1;

            if ($viewer !== null && $reaction->user_id === $viewer->id) {
                $mine[$key][] = $kind;
            }
        }

        return [$counts, $mine];
    }

    /**
     * @param  Collection<int, WallEntry>  $entries
     * @return array{total: int, longSearches: int, medianDays: ?int, withinWeekPct: ?int, sources: ?array<string, int>, earlyReport: ?array{early: int, late: int}, provinces: ?array<string, int>}
     */
    private function computeStats(Collection $entries): array
    {
        $minSample = (int) config('biz.reunited.wall.min_sample');
        $longSearchDays = (int) config('biz.reunited.wall.long_search_days');

        $days = $entries->map(fn (array $entry): ?int => $entry['timeline']->daysToReunion)->filter(fn (?int $days): bool => $days !== null)->values();

        $sources = $entries->pluck('source')->filter(fn (?string $source): bool => array_key_exists((string) $source, (array) config('biz.reunited.sources', [])));

        $timed = $entries->filter(fn (array $entry): bool => $entry['timeline']->reportDelayDays !== null && $entry['timeline']->lostForDays !== null);
        [$early, $late] = $timed->partition(fn (array $entry): bool => $entry['timeline']->reportDelayDays <= 1);
        $earlyMedian = $early->count() >= $minSample ? (int) round($early->map(fn (array $entry): int => $entry['timeline']->lostForDays)->median()) : null;
        $lateMedian = $late->count() >= $minSample ? (int) round($late->map(fn (array $entry): int => $entry['timeline']->lostForDays)->median()) : null;

        $provinces = $entries->pluck('province')->filter();

        return [
            'total' => $entries->count(),
            'longSearches' => $days->filter(fn (int $value): bool => $value >= $longSearchDays)->count(),
            'medianDays' => $days->count() >= $minSample ? (int) round($days->median()) : null,
            'withinWeekPct' => $days->count() >= $minSample ? (int) round($days->filter(fn (int $value): bool => $value <= 7)->count() * 100 / $days->count()) : null,
            'sources' => $sources->count() >= $minSample
                ? $sources->countBy()
                    ->sortDesc()
                    ->mapWithKeys(fn (int $count, string $source): array => [config("biz.reunited.sources.{$source}") => (int) round($count * 100 / $sources->count())])
                    ->all()
                : null,
            'earlyReport' => $earlyMedian !== null && $lateMedian !== null && $earlyMedian < $lateMedian
                ? ['early' => $earlyMedian, 'late' => $lateMedian]
                : null,
            'provinces' => $provinces->count() >= $minSample
                ? $provinces->map(fn (string $province): string => trim($province))->countBy()->sortDesc()->take(5)->all()
                : null,
        ];
    }
}
