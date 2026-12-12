<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ClassifyPetMedia;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Services\Media\MediaClassification;
use App\Services\Media\MediaGate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The sweep screen: every pet photo nobody has looked at yet, plus the ones
 * already flagged as showing people.
 *
 * Only the uploaded `photos` collection is listed. Generated posters are closed
 * by construction and never need a decision, so putting them here would bury the
 * images that do.
 */
class MediaReviewQueueController extends Controller
{
    private const STATES = ['sin-clasificar', 'familia', 'restringidas', 'todas'];

    private const PER_PAGE = 24;

    public function __construct(
        private readonly ClassifyPetMedia $classifyPetMedia,
        private readonly MediaGate $gate,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize(MediaGate::PERMISSION);

        $state = $request->string('estado')->toString();
        $state = in_array($state, self::STATES, true) ? $state : 'sin-clasificar';

        $media = $this->filtered($state)
            ->with('model')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.media-review.index', [
            'items' => $this->present($media),
            'media' => $media,
            'currentState' => $state,
            'categories' => MediaCategory::ordered(),
            'visibilities' => MediaVisibility::ordered(),
            'counts' => [
                'sin-clasificar' => $this->filtered('sin-clasificar')->count(),
                'familia' => $this->filtered('familia')->count(),
                'restringidas' => $this->filtered('restringidas')->count(),
                'todas' => $this->filtered('todas')->count(),
            ],
        ]);
    }

    /**
     * Reclassify a batch in one pass. Sweeping a queue one dropdown at a time is
     * how a queue stops being swept.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize(MediaGate::PERMISSION);

        $validated = $request->validate([
            'media_ids' => ['required', 'array', 'min:1'],
            'media_ids.*' => ['integer'],
            'category' => ['required', 'string'],
            'visibility' => ['required', 'integer'],
        ]);

        $category = MediaCategory::tryFrom((string) $validated['category']);
        $visibility = MediaVisibility::tryFrom((int) $validated['visibility']);

        if ($category === null || $visibility === null) {
            return back()->with('error', 'Categoría o visibilidad inválida.');
        }

        $items = Media::query()
            ->whereIn('id', $validated['media_ids'])
            ->where('model_type', (new Pet)->getMorphClass())
            ->where('collection_name', 'photos')
            ->with('model')
            ->get();

        foreach ($items as $item) {
            $this->classifyPetMedia->execute($item, $category, $visibility, $request->user());
        }

        return back()->with('success', "Se reclasificaron {$items->count()} imágenes.");
    }

    /**
     * @return Builder<Media>
     */
    private function filtered(string $state): Builder
    {
        $query = Media::query()
            ->where('model_type', (new Pet)->getMorphClass())
            ->where('collection_name', 'photos');

        return match ($state) {
            'familia' => $query->where('custom_properties->'.MediaClassification::KEY_CATEGORY, MediaCategory::Family->value),
            'restringidas' => $query->where('custom_properties->'.MediaClassification::KEY_VISIBILITY, '>', MediaVisibility::Everyone->value),
            'todas' => $query,
            default => $query->whereNull('custom_properties->'.MediaClassification::KEY_CLASSIFIED_AT),
        };
    }

    /**
     * @param  LengthAwarePaginator<int, Media>  $media
     * @return array<int, array<string, mixed>>
     */
    private function present(LengthAwarePaginator $media): array
    {
        return collect($media->items())
            ->map(function (Media $item): array {
                $classification = MediaClassification::for($item);
                $pet = $item->model;

                return [
                    'id' => $item->id,
                    'thumb' => $this->gate->url($item, 'thumb'),
                    'full' => $this->gate->url($item),
                    'slot' => (string) $item->getCustomProperty('slot', ''),
                    'classification' => $classification,
                    'pet' => $pet instanceof Pet ? $pet : null,
                    'petUrl' => $pet instanceof Pet ? route('pet.profile', $pet) : null,
                    'uploadedAt' => $item->created_at,
                ];
            })
            ->all();
    }
}
