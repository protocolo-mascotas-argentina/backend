<?php

namespace App\Services\CaseReview;

use App\Enums\CaseReviewDecision;
use App\Enums\CaseReviewReason;
use App\Enums\CaseReviewRunStatus;
use App\Enums\CaseReviewTier;
use App\Enums\PetPostKind;
use App\Models\CaseReviewItem;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaGate;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Turns review slides into the light JSON the movie plays, one page at a
 * time. Photos go through MediaGate for the viewer; reasons are worded as
 * what each person loaded, never as fact. Numbers stay out unless the viewer
 * is a moderator.
 */
class CaseReviewPresenter
{
    public const PAGE_SIZE = 30;

    public const MAX_PAGE_SIZE = 120;

    /**
     * Photos a montage tile carries: enough to cycle through while the scanner
     * sits on it, without bloating a page of slides.
     */
    public const MONTAGE_PHOTOS = 4;

    public const SCOPE_LATEST = 'latest';

    public const SCOPE_ALL = 'all';

    /**
     * Every post reviewed for the case, once, by its latest slide: what the
     * summary counts and what "Revisá cada caso" walks through.
     */
    public const SCOPE_CURRENT = 'current';

    public const FILTER_ALL = 'all';

    public const FILTER_DECISION = 'decision';

    public const FILTER_SPARED = 'spared';

    /**
     * Only what the viewer has not reviewed yet, so a review continues where
     * it was left.
     */
    public const FILTER_PENDING = 'pending';

    public function __construct(
        private readonly MediaGate $mediaGate,
        private readonly CaseReviewAccess $access,
        private readonly CaseReviewProgress $progress,
    ) {}

    /**
     * @return array{name: string, ref: string|null, female: bool, url: string|null, photos: array<int, array{id: int|null, thumb: string, full: string}>}
     */
    public function lostSide(LostPet $lostPet, User $viewer): array
    {
        $lostPet->loadMissing('petable.media');

        return [
            'name' => $this->petName($lostPet),
            'ref' => $lostPet->petable instanceof Pet ? $lostPet->petable->reference() : null,
            'female' => $lostPet->gender === Gender::FEMALE->value,
            'url' => $lostPet->petable instanceof Pet ? route('pet.profile', $lostPet->petable) : null,
            'photos' => $this->photos($lostPet, $viewer, null),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, next: int|null, total: int}
     */
    public function page(LostPet $lostPet, User $viewer, string $scope, string $filter, int $offset, int $limit): array
    {
        $limit = max(1, min(self::MAX_PAGE_SIZE, $limit));
        $query = $this->query($lostPet, $viewer, $scope, $filter);
        $total = (clone $query)->count();

        $items = $query->with('run:id,number,built_at')->skip(max(0, $offset))->take($limit)->get();
        $staff = $this->access->isStaff($viewer);

        $counterparts = $this->counterparts($items);
        $pairs = $this->pairs($items);
        $marks = $this->progress->marksFor($viewer, $items->pluck('id'));

        return [
            'items' => $items->map(fn (CaseReviewItem $item): array => $this->slide(
                $item,
                $counterparts->get($item->ref()),
                $pairs->get($item->ref()),
                $marks->get($item->id),
                $viewer,
                $staff,
            ))->all(),
            'next' => $offset + $limit < $total ? $offset + $limit : null,
            'total' => $total,
        ];
    }

    /**
     * @return Builder<CaseReviewItem>
     */
    private function query(LostPet $lostPet, User $viewer, string $scope, string $filter): Builder
    {
        $decided = [CaseReviewDecision::Discarded->value, CaseReviewDecision::Spared->value];

        $query = match ($scope) {
            self::SCOPE_CURRENT => $this->progress->latestItems($lostPet)->orderByDesc('case_review_run_id'),
            default => CaseReviewItem::query()
                ->whereIn('case_review_items.case_review_run_id', $lostPet->caseReviewRuns()
                    ->where('status', CaseReviewRunStatus::Ready)
                    ->when($scope !== self::SCOPE_ALL, fn ($runs) => $runs->reorder('number', 'desc')->limit(1))
                    ->pluck('id'))
                ->orderBy('case_review_run_id'),
        };

        return $query
            ->when($filter === self::FILTER_DECISION, fn (Builder $query) => $query
                ->where('needs_decision', true)
                ->whereDoesntHave('marks', fn (Builder $marks) => $marks->where('user_id', $viewer->id)->whereIn('decision', $decided)))
            ->when($filter === self::FILTER_PENDING, fn (Builder $query) => $query
                ->whereDoesntHave('marks', fn (Builder $marks) => $marks->where('user_id', $viewer->id)->whereIn('decision', $decided))
                ->where(fn (Builder $query) => $query
                    ->where('needs_decision', true)
                    ->orWhereDoesntHave('marks', fn (Builder $marks) => $marks->where('user_id', $viewer->id))))
            ->when($filter === self::FILTER_SPARED, fn (Builder $query) => $query->whereHas('marks', fn (Builder $marks) => $marks
                ->where('user_id', $viewer->id)
                ->where('decision', CaseReviewDecision::Spared)))
            ->orderBy('position');
    }

    /**
     * @param  Collection<int, CaseReviewItem>  $items
     * @return Collection<string, FoundPet|SeenPet>
     */
    private function counterparts(Collection $items): Collection
    {
        return collect([PetPostKind::Found, PetPostKind::Seen])->flatMap(function (PetPostKind $kind) use ($items): Collection {
            $ids = $items->where('kind', $kind)->pluck('counterpart_id')->unique()->values();

            if ($ids->isEmpty()) {
                return collect();
            }

            $query = $kind === PetPostKind::Found ? FoundPet::query() : SeenPet::query();

            return $query
                ->whereIn('id', $ids->all())
                ->with(['petable.media', 'location:id,city'])
                ->get()
                ->toBase()
                ->mapWithKeys(fn (FoundPet|SeenPet $post): array => ["{$kind->value}:{$post->id}" => $post]);
        });
    }

    /**
     * Live state of the pairs the engine kept: votes, a dismissal, a case.
     *
     * @param  Collection<int, CaseReviewItem>  $items
     * @return Collection<string, PetComparison|PetSightseeing>
     */
    private function pairs(Collection $items): Collection
    {
        $ids = fn (PetPostKind $kind): array => $items->where('kind', $kind)->whereNotNull('comparison_id')->pluck('comparison_id')->unique()->values()->all();

        $found = PetComparison::query()->whereIn('id', $ids(PetPostKind::Found))->with('matchCase')->get()->toBase()
            ->mapWithKeys(fn (PetComparison $pair): array => ["found:{$pair->found_pet_id}" => $pair]);
        $seen = PetSightseeing::query()->whereIn('id', $ids(PetPostKind::Seen))->get()->toBase()
            ->mapWithKeys(fn (PetSightseeing $pair): array => ["seen:{$pair->seen_pet_id}" => $pair]);

        return $found->merge($seen);
    }

    /**
     * @return array<string, mixed>
     */
    private function slide(CaseReviewItem $item, FoundPet|SeenPet|null $post, PetComparison|PetSightseeing|null $pair, ?CaseReviewDecision $decision, User $viewer, bool $staff): array
    {
        $full = $item->tier->isFullSlide();
        $photos = $post === null ? [] : $this->photos($post, $viewer, $item->best_counterpart_media_id, limit: $full ? null : self::MONTAGE_PHOTOS);

        $slide = [
            'id' => $item->id,
            'run' => $item->run->number,
            'kind' => $item->kind->value,
            'tier' => $item->tier->value,
            'full' => $full,
            'urgent' => $item->urgent,
            'needs_decision' => $item->needs_decision,
            'decision' => $decision?->value,
            'available' => $post !== null,
            'ref' => $post?->petable instanceof Pet ? $post->petable->reference() : null,
            'changed' => $post !== null && $this->changedSince($item, $post),
            'title' => $this->title($item),
            'place' => $this->place($item, $post),
            'photos' => $photos,
            'reasons' => array_map(fn (array $reason): array => $this->reason($item, $reason), $item->reasons ?? []),
            'similarity' => $this->similarity($item),
            'best_lost_media_id' => $item->best_lost_media_id,
        ];

        if (! $full) {
            return $slide;
        }

        return [
            ...$slide,
            'url' => $post?->petable instanceof Pet ? route('pet.profile', $post->petable) : null,
            'traits' => $item->details['traits'] ?? [],
            'colors' => $item->details['colors'] ?? null,
            'pair' => $this->pairState($item, $pair),
            'staff' => $staff ? [
                'photo_score' => $item->photo_score,
                'trait_match' => $item->trait_match,
                'comparison_id' => $item->comparison_id,
                'trait_computed' => (bool) ($item->details['trait_computed'] ?? false),
                'counterpart' => "{$item->kind->value}#{$item->counterpart_id}",
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function pairState(CaseReviewItem $item, PetComparison|PetSightseeing|null $pair): ?array
    {
        if ($pair === null) {
            return null;
        }

        return [
            'ref' => $pair->reference(),
            'url' => $pair instanceof PetComparison ? route('pet.matches.show', $pair->id) : route('pet.sightseeings.show', $pair->id),
            'votes' => (int) $pair->votes_balance,
            'dismissed' => $pair->owner_dismissed_at !== null,
            'rescued' => $pair->isRescued(),
            'case' => $pair instanceof PetComparison ? $pair->caseStateLabel() : null,
            'label' => $item->tier === CaseReviewTier::Kept ? 'En seguimiento' : null,
        ];
    }

    /**
     * @return array{code: string, label: string, text: string}
     */
    private function reason(CaseReviewItem $item, array $reason): array
    {
        $code = CaseReviewReason::tryFrom((string) ($reason['code'] ?? ''));
        $verb = $item->kind === PetPostKind::Seen ? 'Visto' : 'Encontrado';

        $text = match ($code) {
            CaseReviewReason::Species => 'Según lo cargado: '.$this->speciesLabel($reason['lost'] ?? null).' ↔ '.$this->speciesLabel($reason['theirs'] ?? null),
            CaseReviewReason::Sex => 'Según lo cargado: '.$this->sexLabel($reason['lost'] ?? null).' ↔ '.$this->sexLabel($reason['theirs'] ?? null),
            CaseReviewReason::Dates => ($reason['days_before'] ?? null) === null
                ? 'No tiene fecha cargada'
                : "{$verb} ".$this->days((int) $reason['days_before']).' antes de la pérdida',
            CaseReviewReason::Radius => 'A '.($reason['km'] ?? '?').' km (la zona de búsqueda es de '.($reason['radius_km'] ?? '?').' km)',
            CaseReviewReason::Unplaced => 'No tiene una ubicación cargada que podamos ubicar en el mapa, así que el motor nunca pudo cruzarlo',
            CaseReviewReason::Closed => 'La publicación figura como '.mb_strtolower(PostStatus::tryFrom((string) ($reason['status'] ?? ''))?->label() ?? 'cerrada'),
            CaseReviewReason::Traits => 'Los rasgos cargados coinciden poco',
            null => 'Descartado',
        };

        return $code === null
            ? ['code' => 'unknown', 'label' => 'Descartado', 'text' => $text]
            : ['code' => $code->value, 'label' => $code->label(), 'text' => $text];
    }

    /**
     * @return array{label: string, level: int|null}
     */
    private function similarity(CaseReviewItem $item): array
    {
        if ($item->photo_score === null) {
            return ['label' => 'Sin foto comparable', 'level' => null];
        }

        $level = (int) round(max(0.0, min(1.0, $item->photo_score)) * 100);

        return [
            'label' => match (true) {
                $item->photo_score >= 0.85 => 'Fotos muy parecidas',
                $item->photo_score >= 0.70 => 'Fotos parecidas',
                default => 'Fotos poco parecidas',
            },
            'level' => $level,
        ];
    }

    private function title(CaseReviewItem $item): string
    {
        $when = $item->occurred_at;

        if ($item->kind === PetPostKind::Seen) {
            return $when === null ? 'Avistaje sin fecha' : 'Visto el '.$when->translatedFormat('j \d\e F, H:i');
        }

        return $when === null ? 'Encontrado, sin fecha' : 'Encontrado el '.$when->translatedFormat('j \d\e F');
    }

    private function place(CaseReviewItem $item, FoundPet|SeenPet|null $post): ?string
    {
        $parts = array_filter([
            $post?->location?->city,
            $item->distance_km === null ? null : 'a '.max(1, $item->distance_km).' km',
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    private function changedSince(CaseReviewItem $item, FoundPet|SeenPet $post): bool
    {
        $reviewedAt = $item->counterpart_updated_at;

        if ($reviewedAt === null) {
            return false;
        }

        $latest = collect([$post->updated_at, $post->petable?->updated_at])
            ->filter(fn ($moment): bool => $moment instanceof CarbonInterface)
            ->max();

        return $latest !== null && $latest->gt($reviewedAt);
    }

    /**
     * The photos the viewer may see, the best matching one first, as many as
     * `$limit` allows (all of them when null).
     *
     * @return array<int, array{id: int|null, thumb: string, full: string}>
     */
    private function photos(LostPet|FoundPet|SeenPet $post, User $viewer, ?int $bestMediaId, ?int $limit = null): array
    {
        $pet = $post->petable;

        if (! $pet instanceof Pet || $pet->hasInvalidPhoto()) {
            return [];
        }

        $media = $pet->visiblePhotos($viewer)
            ->sortBy(fn (Media $media): int => $media->getKey() === $bestMediaId ? 0 : 1, SORT_REGULAR)
            ->values();

        if ($media->isEmpty()) {
            if ($pet->allPhotos()->isNotEmpty()) {
                return [];
            }

            $legacyThumb = $post->getThumbnailURL();
            $legacyFull = $post->getPictureURL() ?? $legacyThumb;

            return $legacyThumb === null || str_starts_with($legacyThumb, 'data:')
                ? []
                : [['id' => null, 'thumb' => $legacyThumb, 'full' => $legacyFull]];
        }

        return ($limit === null ? $media : $media->take($limit))
            ->map(fn (Media $media): array => [
                'id' => $media->getKey(),
                'thumb' => $this->mediaGate->url($media, $media->hasGeneratedConversion('thumb') ? 'thumb' : ''),
                'full' => $this->mediaGate->url($media, $media->hasGeneratedConversion('optimized') ? 'optimized' : ''),
            ])
            ->values()
            ->all();
    }

    private function petName(LostPet $lostPet): string
    {
        return trim((string) ($lostPet->petable?->name ?: $lostPet->pet_name)) ?: 'tu mascota';
    }

    private function speciesLabel(?string $value): string
    {
        return match ($value) {
            'dog', Species::DOG->value => 'perro',
            'cat', Species::CAT->value => 'gato',
            default => 'sin dato',
        };
    }

    private function sexLabel(?string $value): string
    {
        return match (Gender::tryFrom((string) $value)) {
            Gender::MALE => 'macho',
            Gender::FEMALE => 'hembra',
            default => 'sin dato',
        };
    }

    private function days(int $days): string
    {
        return $days === 1 ? '1 día' : "{$days} días";
    }
}
