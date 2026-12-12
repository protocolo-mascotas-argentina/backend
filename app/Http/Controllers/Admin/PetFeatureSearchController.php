<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchPetFeaturesRequest;
use App\Services\PetFeatures\PetFeatureQueries;
use App\Services\PetFeatures\PetFeatureResultRows;
use App\Services\PetFeatures\PetFeatureSearch;
use App\Services\QuickSearch\PlaceResolver;
use App\Utils\Enums\Species;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * "Buscar por señas": staff type the señas a family or a finder describes and
 * get the cases that share them. Team-only by design; see {@see PetFeatureSearch}.
 */
class PetFeatureSearchController extends Controller
{
    public function index(SearchPetFeaturesRequest $request, PetFeatureQueries $queries, PetFeatureSearch $search, PetFeatureResultRows $rows, PlaceResolver $places): View
    {
        $text = trim((string) $request->validated('q', ''));
        $species = (string) ($request->validated('species') ?? Species::DOG->value);
        $kinds = array_map(fn (string $kind): PetPostKind => PetPostKind::from($kind), (array) ($request->validated('kinds') ?? []));
        $kinds = $kinds === [] ? PetPostKind::cases() : $kinds;

        $place = null;
        $outcome = null;

        if ($text !== '') {
            $place = $places->resolve($request->validated('place'), $species);
            $radius = $request->validated('radius_km') !== null ? (float) $request->validated('radius_km') : $place['radius_km'] ?? null;

            $outcome = $search->search($queries->fromText(
                $text,
                $species,
                $kinds,
                lat: $place['lat'] ?? null,
                lng: $place['lng'] ?? null,
                radiusKm: $place !== null ? $radius : null,
                from: $request->validated('from') !== null ? Carbon::parse($request->validated('from')) : null,
                until: $request->validated('until') !== null ? Carbon::parse($request->validated('until')) : null,
                includeClosed: $request->boolean('closed'),
            ));

            activity()
                ->causedBy($request->user())
                ->withProperties([
                    'type' => 'info',
                    'q' => $text,
                    'species' => $species,
                    'kinds' => array_map(fn (PetPostKind $kind): string => $kind->value, $kinds),
                    'place' => $request->validated('place'),
                    'radius_km' => $place !== null ? $radius : null,
                    'from' => $request->validated('from'),
                    'until' => $request->validated('until'),
                    'closed' => $request->boolean('closed'),
                    'results' => $outcome['results']->count(),
                ])
                ->log('buscó casos por señas particulares');
        }

        return view('admin.pet-features.search', [
            'text' => $text,
            'species' => $species,
            'kinds' => $kinds,
            'allKinds' => PetPostKind::cases(),
            'place' => $place,
            'placeMissed' => filled($request->validated('place')) && $place === null && $text !== '',
            'outcome' => $outcome,
            'rows' => $outcome === null ? [] : $rows->rows($outcome['results']),
        ]);
    }
}
