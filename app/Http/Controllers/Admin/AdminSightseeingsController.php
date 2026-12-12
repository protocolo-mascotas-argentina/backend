<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Services\Process\PetCompare\PetCompare;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Debugging console for the matching engine: browses the pairs it produced,
 * either lost-vs-found ({@see PetComparison}) or lost-vs-seen
 * ({@see PetSightseeing}), and shows how each pair scored.
 */
class AdminSightseeingsController extends Controller
{
    /** @var array<int, string> */
    private const SORTABLE_COLUMNS = ['score', 'match', 'distance', 'votes_balance', 'created_at', 'updated_at'];

    /**
     * Match-band filters mapped to their human readable label.
     *
     * @var array<string, string>
     */
    private const FILTERS = [
        'high' => 'Alta coincidencia',
        'medium' => 'Media coincidencia',
        'low' => 'Baja coincidencia',
        'downvoted' => 'Votos negativos',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [20, 50, 100];

    private const DEFAULT_PER_PAGE = 20;

    public function __construct(
        private MatchingSettings $settings,
        private PetCompare $petCompare,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view form submissions');

        $reference = trim((string) $request->query('ref', ''));
        $type = $this->typeForReference($reference) ?? $this->resolveType($request);
        $filter = $this->resolveFilter($request);
        $sortBy = $this->resolveSort($request);
        $sortDir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);
        $threshold = $this->settings->matchThreshold;

        $query = $type === 'comparisons'
            ? PetComparison::query()->with(['lostPet.petable', 'lostPet.location', 'foundPet.petable', 'foundPet.location'])
            : PetSightseeing::query()->with(['lostPet.petable', 'lostPet.location', 'seenPet.petable', 'seenPet.location']);

        if ($reference !== '') {
            $this->filterByReference($query, $reference, $type);
        }

        match ($filter) {
            'high' => $query->where('match', '>=', $threshold),
            'medium' => $query->where('match', '>=', 50)->where('match', '<', $threshold),
            'low' => $query->where('match', '<', 50),
            'downvoted' => $query->where('votes_balance', '<', 0),
            default => null,
        };

        $items = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('admin.sightseeings.index', [
            'items' => $items,
            'rows' => $this->rows($items, $type, $threshold),
            'type' => $type,
            'filter' => $filter,
            'currentReference' => $reference,
            'availableFilters' => self::FILTERS,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats($type, $threshold),
            'engine' => $this->engine($type, $threshold),
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $this->authorize('view form submissions');

        $type = $this->resolveType($request);

        $item = $type === 'comparisons'
            ? PetComparison::with([
                'lostPet.petable', 'lostPet.location', 'lostPet.contact',
                'foundPet.petable', 'foundPet.location', 'foundPet.contact',
            ])->findOrFail($id)
            : PetSightseeing::with([
                'lostPet.petable', 'lostPet.location', 'lostPet.contact',
                'seenPet.petable', 'seenPet.location', 'seenPet.contact',
            ])->findOrFail($id);

        $threshold = $this->settings->matchThreshold;

        return view('admin.sightseeings.show', [
            'item' => $item,
            'type' => $type,
            'lostSide' => $this->side($item->lostPet, 'Perdido', 'Perdido el'),
            'otherSide' => $type === 'comparisons'
                ? $this->side($item->foundPet, 'Encontrado', 'Encontrado el')
                : $this->side($item->seenPet, 'Avistado', 'Visto el'),
            'matchThreshold' => $threshold,
            'matchTone' => $this->matchTone((int) $item->match, $threshold),
            'maxScore' => $this->petCompare->getMaxScore(),
            'publicUrl' => $type === 'comparisons'
                ? route('pet.matches.show', $item->id)
                : route('pet.sightseeings.show', $item->id),
        ]);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->authorize('manage posts');

        $type = $this->resolveType($request);

        $item = $type === 'comparisons'
            ? PetComparison::findOrFail($id)
            : PetSightseeing::findOrFail($id);

        $item->delete();

        return redirect()
            ->route('admin.sightseeings.index', ['type' => $type])
            ->with('status', $type === 'comparisons' ? 'Comparación eliminada.' : 'Avistaje eliminado.');
    }

    /**
     * A reference that names one of the two queues moves the console to it, so
     * pasting an MMS while browsing avistajes lands on the right tab.
     */
    private function typeForReference(string $reference): ?string
    {
        return match (true) {
            PetComparison::isReference($reference) => 'comparisons',
            PetSightseeing::isReference($reference) => 'sightseeings',
            default => null,
        };
    }

    /**
     * Search by any reference the team quotes: the pair itself (MMS for
     * lost-vs-found, MMA for lost-vs-seen) or one of the pets (MMN). A bare
     * number is read as the pair's own id.
     *
     * @param  Builder<PetComparison>|Builder<PetSightseeing>  $query
     */
    private function filterByReference(Builder $query, string $reference, string $type): void
    {
        if (Pet::isReference($reference)) {
            $petId = Pet::parseReference($reference);
            $counterpart = $type === 'comparisons' ? 'foundPet' : 'seenPet';

            $query->where(
                fn (Builder $petQuery) => $petQuery
                    ->whereHas('lostPet', fn (Builder $post) => $post->where('petable_id', $petId))
                    ->orWhereHas($counterpart, fn (Builder $post) => $post->where('petable_id', $petId))
            );

            return;
        }

        $model = $type === 'comparisons' ? PetComparison::class : PetSightseeing::class;

        $query->whereKey($model::parseReference($reference) ?? 0);
    }

    private function resolveType(Request $request): string
    {
        return $request->query('type') === 'comparisons' ? 'comparisons' : 'sightseeings';
    }

    private function resolveFilter(Request $request): ?string
    {
        $filter = (string) $request->query('filter');

        return array_key_exists($filter, self::FILTERS) ? $filter : null;
    }

    private function resolveSort(Request $request): string
    {
        $sort = $request->query('sort');

        return is_string($sort) && in_array($sort, self::SORTABLE_COLUMNS, true) ? $sort : 'score';
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * The match bands the panel colours by. They follow the live matching
     * setting, not a config default, so the labels agree with the filters.
     */
    private function matchTone(int $match, int $threshold): string
    {
        return match (true) {
            $match >= $threshold => 'success',
            $match >= 50 => 'warning',
            default => 'error',
        };
    }

    /**
     * One entry per listed pair, with both posts already resolved.
     *
     * @param  iterable<int, PetComparison|PetSightseeing>  $items
     * @return array<int, array<string, mixed>>
     */
    private function rows(iterable $items, string $type, int $threshold): array
    {
        $rows = [];

        foreach ($items as $item) {
            $rows[] = [
                'item' => $item,
                'lost' => $this->summary($item->lostPet, 'Perdido el'),
                'other' => $type === 'comparisons'
                    ? $this->summary($item->foundPet, 'Encontrado el')
                    : $this->summary($item->seenPet, 'Visto el'),
                'matchTone' => $this->matchTone((int) $item->match, $threshold),
            ];
        }

        return $rows;
    }

    /**
     * The compact form of a post used in the table.
     *
     * @return array<string, mixed>|null
     */
    private function summary(LostPet|FoundPet|SeenPet|null $post, string $dateLabel): ?array
    {
        if ($post === null) {
            return null;
        }

        return [
            'name' => $post->pet_name ?: 'Sin nombre',
            'reference' => $post->petable instanceof Pet ? $post->petable->reference() : '#'.$post->id,
            'status' => PostStatus::tryFrom((string) $post->status),
            'thumbnail' => $post->getThumbnailURL(),
            'dateLabel' => $dateLabel,
            'date' => $this->postDate($post)->format('d/m/Y'),
        ];
    }

    /**
     * The full form of a post used in the side-by-side detail panels.
     *
     * @return array<string, mixed>
     */
    private function side(LostPet|FoundPet|SeenPet|null $post, string $label, string $dateLabel): array
    {
        if ($post === null) {
            return ['label' => $label, 'post' => null];
        }

        $pet = $post->petable instanceof Pet ? $post->petable : null;

        return [
            'label' => $label,
            'post' => $post,
            'pet' => $pet,
            'name' => $post->pet_name ?: 'Sin nombre',
            'status' => PostStatus::tryFrom((string) $post->status),
            'thumbnail' => $post->getThumbnailURL(),
            'dateLabel' => $dateLabel,
            'date' => $this->postDate($post)->format('d/m/Y'),
            'attributes' => $pet === null ? [] : [
                'Especie' => $pet->species,
                'Género' => $pet->gender,
                'Raza' => $pet->breed ?? '-',
                'Tamaño' => $pet->size ?? '-',
                'Largo pelo' => $pet->coat_length ?? '-',
                'Largo cola' => $pet->tail_length ?? '-',
                'Castrado' => $pet->is_neutered ?? '-',
                'Collar' => $pet->collar ?? '-',
            ],
            'coatColors' => $pet === null
                ? []
                : array_values(array_filter([$pet->coat_color_1, $pet->coat_color_2, $pet->coat_color_3])),
            'eyesColor' => $pet?->eyes_color,
            'collarColor' => $pet?->collar_color,
            'address' => $post->location->friendly_address,
            'coordinates' => $post->location->lat && $post->location->lng
                ? $post->location->lat.', '.$post->location->lng
                : null,
        ];
    }

    private function postDate(LostPet|FoundPet|SeenPet $post): Carbon
    {
        return match (true) {
            $post instanceof LostPet => $post->lost_at,
            $post instanceof FoundPet => $post->found_at,
            default => $post->seen_at,
        };
    }

    /**
     * @return array<string, int|string>
     */
    private function engine(string $type, int $threshold): array
    {
        return [
            'threshold' => $threshold,
            'maxScore' => $this->petCompare->getMaxScore(),
            'version' => $this->petCompare->getVersion(),
            'queue' => $type === 'comparisons' ? 'comparisons' : 'sightseeings',
        ];
    }

    /**
     * @return array<string, int>
     */
    private function stats(string $type, int $threshold): array
    {
        /** @var class-string<PetComparison|PetSightseeing> $model */
        $model = $type === 'comparisons' ? PetComparison::class : PetSightseeing::class;

        return [
            'total' => $model::query()->count(),
            'high' => $model::query()->where('match', '>=', $threshold)->count(),
            'medium' => $model::query()->where('match', '>=', 50)->where('match', '<', $threshold)->count(),
            'low' => $model::query()->where('match', '<', 50)->count(),
            'downvoted' => $model::query()->where('votes_balance', '<', 0)->count(),
            'active_lost_pets' => LostPet::query()->where('status', PostStatus::ACTIVE->value)->count(),
            'active_other_pets' => $type === 'comparisons'
                ? FoundPet::query()->where('status', PostStatus::ACTIVE->value)->count()
                : SeenPet::query()->where('status', PostStatus::ACTIVE->value)->count(),
        ];
    }
}
