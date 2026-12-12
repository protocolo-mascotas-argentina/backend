<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchPetsRequest;
use App\Services\Posts\PetPostCard;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use App\Utils\Animals\AnimalConfig;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FindPetsController extends Controller
{
    /**
     * A moderator working a case looks at the neighbourhood around the
     * reported address, not at the whole province.
     */
    private const RADIUS_KM = 50;

    public function __construct(
        private readonly AnimalConfig $animalConfig,
        private readonly PetPostQuery $petPosts,
        private readonly PetPostCard $cards,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.pets.find', [
            'coatColors' => $this->animalConfig->getCombinedConfig('colors.coat'),
        ]);
    }

    public function execute(SearchPetsRequest $request)
    {
        $kind = PetPostKind::tryFrom((string) $request->get('condition'));

        if ($kind === null) {
            return back()
                ->withInput()
                ->withErrors(['condition' => 'Elegí si buscás perdidos, encontrados o avistados.']);
        }

        $filters = PetPostFilters::fromFinderRequest($request, $kind, self::RADIUS_KM);
        $center = $this->petPosts->center($filters);
        $results = $this->petPosts->results($filters);

        return view('search.map', [
            'apikey' => config('services.google.apikey'),
            'pets' => $this->cards->forAll($results, $center['lat'] ?? null, $center['lng'] ?? null),
            'viewCenter' => ['lat' => $center['lat'] ?? null, 'lng' => $center['lng'] ?? null],
        ]);
    }
}
