<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchPetsRequest;
use App\Services\Posts\PetPostCard;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use App\Utils\Animals\AnimalConfig;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\Species;
use App\Utils\Enums\TagFacet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Tags\Tag;

class SearchPetsController extends Controller
{
    public function __construct(
        private readonly AnimalConfig $animalConfig,
        private readonly Breeds $breeds,
        private readonly PetPostQuery $petPosts,
        private readonly PetPostCard $cards,
    ) {}

    public function index(Request $request): View
    {
        $locale = app()->getLocale();

        return view('forms.search.unified', [
            'tags' => Tag::query()
                ->where(fn ($tag) => $tag->whereNull('type')->orWhere('type', '!=', TagFacet::Accesorio->value))
                ->orderBy("name->{$locale}")
                ->get(),
            'catBreeds' => $this->breeds->getValues(Species::CAT)->toArray(),
            'dogBreeds' => $this->breeds->getValues(Species::DOG)->toArray(),
            'coatColors' => $this->animalConfig->getCombinedConfig('colors.coat'),
            'coatColorLabels' => config('biz.color_labels'),
            'initialFilters' => $this->parseFiltersFromRequest($request),
            'apikey' => config('services.google.apikey'),
        ]);
    }

    /**
     * The search itself: filters in, cards out. Everything the two used to do
     * by hand — reading the query string, building the query, measuring
     * colours, shaping the payload — now belongs to the three collaborators.
     */
    public function searchAjax(SearchPetsRequest $request): JsonResponse
    {
        $filters = PetPostFilters::fromSearchRequest($request);
        $center = $this->petPosts->center($filters);
        $results = $this->petPosts->results($filters);

        $this->logSearch($filters->state);

        return response()->json([
            'success' => true,
            'radius' => $filters->radiusKm,
            'pets' => $this->cards->forAll($results, $center['lat'] ?? null, $center['lng'] ?? null),
            'appliedFilters' => $filters->describe(),
            'debug' => [
                'totalBeforeColorFilter' => $results->scanned,
                'totalAfterColorFilter' => $results->count(),
                'finalResults' => $results->count(),
            ],
        ]);
    }

    private function logSearch(?string $state): void
    {
        if (! auth()->check()) {
            return;
        }

        activity()
            ->causedBy(auth()->user())
            ->withProperties(['type' => 'info'])
            ->log('hizo una búsqueda de mascotas en '.($state ?? 'todo el país'));
    }

    /**
     * The form is filled in from the query string so a search can be shared as
     * a link.
     *
     * @return array<string, mixed>
     */
    private function parseFiltersFromRequest(Request $request): array
    {
        return [
            'condition' => $request->get('condition', 'lost'),
            'species' => $request->get('species', Species::DOG->value),
            'gender' => $request->get('gender', $request->get('pet_gender', 'U')),
            'city' => $request->get('city', ''),
            'state' => $request->get('state', ''),
            'radius' => $request->get('radius', 35),
            'pet_name' => $request->get('pet_name', ''),
            'breed_id' => $request->get('breed_id', ''),
            'age_range' => $request->get('age_range', ''),
            'size' => $request->get('size', null),
            'coat_length' => $request->get('coat_length', null),
            'coat_color_1' => $request->get('coat_color_1', null),
            'coat_color_2' => $request->get('coat_color_2', null),
            'tail_length' => $request->get('tail_length', null),
            'collar' => $request->get('collar', null),
            'tags' => $request->get('tags', []),
            'extended_mode' => $request->get('extended_mode', '1'),
            'day' => $request->get('day', date('d')),
            'month' => $request->get('month', date('m')),
            'year' => $request->get('year', date('Y')),
            'latitude' => $request->get('latitude', null),
            'longitude' => $request->get('longitude', null),
        ];
    }
}
