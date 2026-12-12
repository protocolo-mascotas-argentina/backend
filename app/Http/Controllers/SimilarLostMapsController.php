<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use Illuminate\View\View;

class SimilarLostMapsController extends Controller
{
    public function index(FoundPet $foundPet): View
    {
        $location = $foundPet->location;

        return view('map', [
            'apikey' => config('services.google.apikey-js'),
            'viewCenter' => $location?->lat && $location?->lng
                ? ['lat' => (float) $location->lat, 'lng' => (float) $location->lng]
                : MapsController::DEFAULT_CENTER,
        ]);
    }
}
