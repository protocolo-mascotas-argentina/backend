<?php

namespace App\Services\PhotoSimilarity;

use App\Enums\PhotoView;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\PetPhotoSimilarityRun;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaGate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the admin view of the shadow photo similarity: the scored pairs with
 * their best photos side by side and, for reference, what the matching engine
 * said about the same pair. Read-only.
 */
class PhotoSimilarityReport
{
    public function __construct(private MediaGate $mediaGate) {}

    /**
     * @param  array{min: int, kind: string, sort: string, pet: string, post: LostPet|FoundPet|SeenPet|null}  $filters
     */
    public function paginate(array $filters, User $viewer, int $perPage = 25): LengthAwarePaginator
    {
        $page = PetPhotoSimilarity::query()
            ->where('model', (string) config('biz.photo_similarity.embedding_model'))
            ->where('score', '>=', $filters['min'] / 100)
            ->when($filters['kind'] === 'found', fn ($query) => $query->where('counterpart_type', (new FoundPet)->getMorphClass()))
            ->when($filters['kind'] === 'seen', fn ($query) => $query->where('counterpart_type', (new SeenPet)->getMorphClass()))
            ->when($filters['post'] !== null, fn ($query) => $filters['post'] instanceof LostPet
                ? $query->where('lost_pet_id', $filters['post']->getKey())
                : $query->where('counterpart_type', $filters['post']->getMorphClass())->where('counterpart_id', $filters['post']->getKey()))
            ->when(
                $filters['sort'] === 'recent',
                fn ($query) => $query->latest('updated_at'),
                fn ($query) => $query->orderByDesc('score'),
            )
            ->with(['lostPet.petable', 'counterpart.petable'])
            ->paginate($perPage)
            ->withQueryString();

        $items = collect($page->items());
        $media = $this->mediaFor($items);
        $engine = $this->engineVerdicts($items);

        return $page->through(fn (PetPhotoSimilarity $similarity): array => $this->row($similarity, $media, $engine, $viewer));
    }

    /**
     * @return array{pairs: int, embedded: int, rejected: int, tokens: int, views: array<int, array{label: string, total: int}>}
     */
    public function stats(): array
    {
        $model = (string) config('biz.photo_similarity.embedding_model');
        $embeddings = PetPhotoEmbedding::query()->where('model', $model);

        $views = (clone $embeddings)
            ->whereNotNull('vector')
            ->selectRaw('view, COUNT(*) as total')
            ->groupBy('view')
            ->orderByDesc('total')
            ->get()
            ->map(fn (PetPhotoEmbedding $row): array => [
                'label' => $row->view?->label() ?? 'Sin etiqueta',
                'total' => (int) $row->getAttribute('total'),
            ])
            ->all();

        return [
            'pairs' => PetPhotoSimilarity::query()->where('model', $model)->count(),
            'embedded' => (clone $embeddings)->whereNotNull('vector')->count(),
            'rejected' => (clone $embeddings)->where('pet_visible', false)->count(),
            'tokens' => (int) (clone $embeddings)->sum('tokens'),
            'views' => $views,
        ];
    }

    /**
     * The latest runs, for one post when the page is filtered, so a moderator
     * can see why a trigger produced nothing.
     *
     * @return array<int, array{status: string, tone: string, hint: string, source: string, by: ?string, pet: ?int, kind: string, pairs_total: int, pairs_scored: int, photos_embedded: int, error: ?string, when: ?string}>
     */
    public function latestRuns(LostPet|FoundPet|SeenPet|null $post = null, int $limit = 10): array
    {
        return PetPhotoSimilarityRun::query()
            ->when($post !== null, fn ($query) => $query
                ->where('post_type', $post->getMorphClass())
                ->where('post_id', $post->getKey()))
            ->with('triggeredBy')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (PetPhotoSimilarityRun $run): array => [
                'status' => $run->status->label(),
                'tone' => $run->status->tone(),
                'hint' => $run->status->hint(),
                'source' => $run->sourceLabel(),
                'by' => $run->triggeredBy?->name,
                'pet' => $run->pet_id,
                'kind' => match ($run->post_type) {
                    (new LostPet)->getMorphClass() => 'Perdido',
                    (new FoundPet)->getMorphClass() => 'Encontrado',
                    default => 'Avistado',
                },
                'pairs_total' => $run->pairs_total,
                'pairs_scored' => $run->pairs_scored,
                'photos_embedded' => $run->photos_embedded,
                'error' => $run->error,
                'when' => $run->created_at?->diffForHumans(),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, Media>  $media
     * @param  array<string, PetComparison|PetSightseeing>  $engine
     * @return array<string, mixed>
     */
    private function row(PetPhotoSimilarity $similarity, Collection $media, array $engine, User $viewer): array
    {
        $lostPost = $similarity->lostPet;
        $counterpart = $similarity->counterpart;
        $isFound = $counterpart instanceof FoundPet;
        $verdict = $engine[$this->pairKey($similarity)] ?? null;
        [$lostView, $counterpartView] = array_pad(explode('/', (string) $similarity->best_views, 2), 2, null);

        return [
            'lost_pet_reference' => $lostPost?->petable_id,
            'score' => (int) round($similarity->score * 100),
            'tone' => match (true) {
                $similarity->score >= 0.9 => 'high',
                $similarity->score >= 0.8 => 'medium',
                default => 'low',
            },
            'same_view_score' => $similarity->same_view_score === null ? null : (int) round($similarity->same_view_score * 100),
            'compared_pairs' => $similarity->compared_pairs,
            'same_view_pairs' => $similarity->same_view_pairs,
            'updated' => $similarity->updated_at?->diffForHumans(),
            'lost' => [
                'title' => $lostPost?->petable?->name ?: 'Perdido #'.$similarity->lost_pet_id,
                'reference' => 'Perdido · MMN '.($lostPost->petable_id ?? '?'),
                'supports' => (int) ($lostPost->supports_count ?? 0),
                'profile_url' => $lostPost?->petable ? route('pet.profile', $lostPost->petable) : null,
                'photo_url' => $this->photoUrl($media->get($similarity->best_lost_media_id), $viewer),
                'view' => $this->viewLabel($lostView),
            ],
            'counterpart' => [
                'title' => $counterpart?->petable?->name ?: ($isFound ? 'Encontrado' : 'Avistado').' #'.$similarity->counterpart_id,
                'reference' => ($isFound ? 'Encontrado' : 'Avistado').' · MMN '.($counterpart->petable_id ?? '?'),
                'supports' => (int) ($counterpart->supports_count ?? 0),
                'profile_url' => $counterpart?->petable ? route('pet.profile', $counterpart->petable) : null,
                'photo_url' => $this->photoUrl($media->get($similarity->best_counterpart_media_id), $viewer),
                'view' => $this->viewLabel($counterpartView),
            ],
            'engine_match' => $verdict === null ? null : (int) $verdict->match,
            'engine_url' => $verdict instanceof PetComparison ? route('pet.matches.show', $verdict) : null,
        ];
    }

    /**
     * @param  Collection<int, PetPhotoSimilarity>  $items
     * @return Collection<int, Media>
     */
    private function mediaFor(Collection $items): Collection
    {
        $ids = $items
            ->flatMap(fn (PetPhotoSimilarity $similarity): array => [$similarity->best_lost_media_id, $similarity->best_counterpart_media_id])
            ->filter()
            ->unique()
            ->values();

        return Media::query()->whereIn('id', $ids)->get()->keyBy('id')->toBase();
    }

    /**
     * What the matching engine scored for the same pairs, keyed like {@see self::pairKey()}.
     *
     * @param  Collection<int, PetPhotoSimilarity>  $items
     * @return array<string, PetComparison|PetSightseeing>
     */
    private function engineVerdicts(Collection $items): array
    {
        $foundType = (new FoundPet)->getMorphClass();
        [$found, $seen] = $items->partition(fn (PetPhotoSimilarity $similarity): bool => $similarity->counterpart_type === $foundType);

        $verdicts = [];

        if ($found->isNotEmpty()) {
            PetComparison::query()
                ->whereIn('lost_pet_id', $found->pluck('lost_pet_id'))
                ->whereIn('found_pet_id', $found->pluck('counterpart_id'))
                ->get()
                ->each(function (PetComparison $comparison) use (&$verdicts, $foundType): void {
                    $verdicts[$comparison->lost_pet_id.':'.$foundType.':'.$comparison->found_pet_id] = $comparison;
                });
        }

        if ($seen->isNotEmpty()) {
            $seenType = (new SeenPet)->getMorphClass();

            PetSightseeing::query()
                ->whereIn('lost_pet_id', $seen->pluck('lost_pet_id'))
                ->whereIn('seen_pet_id', $seen->pluck('counterpart_id'))
                ->get()
                ->each(function (PetSightseeing $sightseeing) use (&$verdicts, $seenType): void {
                    $verdicts[$sightseeing->lost_pet_id.':'.$seenType.':'.$sightseeing->seen_pet_id] = $sightseeing;
                });
        }

        return $verdicts;
    }

    private function pairKey(PetPhotoSimilarity $similarity): string
    {
        return $similarity->lost_pet_id.':'.$similarity->counterpart_type.':'.$similarity->counterpart_id;
    }

    private function photoUrl(?Media $media, User $viewer): ?string
    {
        if ($media === null || ! $this->mediaGate->allows($media, $viewer)) {
            return null;
        }

        return $this->mediaGate->url($media, 'thumbnail');
    }

    private function viewLabel(?string $view): string
    {
        return PhotoView::tryFrom((string) $view)?->label() ?? 'Sin etiqueta';
    }
}
