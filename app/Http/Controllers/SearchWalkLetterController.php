<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchWalkLetterRequest;
use App\Models\Pet;
use App\Services\SearchWalks\SearchWalkLetter;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The open letter inviting the barrio to the caminatas solidarias, printed to
 * paste next to the flyer. Nothing is stored: the family checks the zone and
 * downloads a fresh copy whenever they need one.
 */
class SearchWalkLetterController extends Controller
{
    public function show(Pet $pet, SearchWalkLetterRequest $request, SearchWalkLetter $letter): View
    {
        return view('search-walks.letter', [
            'pet' => $pet,
            'zone' => $letter->suggestedZone($request->casePost()),
            'validDays' => (int) config('biz.search_walks.letter_days', 90),
        ]);
    }

    public function download(Pet $pet, SearchWalkLetterRequest $request, SearchWalkLetter $letter): Response
    {
        $zone = $request->validated('zona');

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'zone' => $zone])
            ->log('descargó la carta de caminatas solidarias');

        return $letter->pdf($pet, $zone)->download('mision-mascota-caminatas-solidarias.pdf');
    }
}
