<?php

namespace App\Http\Controllers;

use App\Models\LostPet;
use Illuminate\View\View;

class SimilarFoundMapsController extends Controller
{
    public function index(LostPet $lostPet): View
    {
        $location = $lostPet->location;

        return view('map', [
            'apikey' => config('services.google.apikey-js'),
            'viewCenter' => $location?->lat && $location?->lng
                ? ['lat' => (float) $location->lat, 'lng' => (float) $location->lng]
                : MapsController::DEFAULT_CENTER,
        ]);
    }
}
