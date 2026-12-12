<?php

namespace App\Http\Controllers;

use App\Enums\PetPostKind;
use App\Services\Posts\PetPostCard;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapsController extends Controller
{
    /**
     * Centre of the country's busiest area, used until the visitor's browser
     * offers a position of its own.
     */
    public const DEFAULT_CENTER = ['lat' => -34.634782871960454, 'lng' => -58.47361070091693];

    public function __construct(
        private readonly PetPostQuery $petPosts,
        private readonly PetPostCard $cards,
    ) {}

    public function index(Request $request): View
    {
        $pets = [];

        foreach (PetPostKind::cases() as $kind) {
            $results = $this->petPosts->results(PetPostFilters::activeOfKind($kind));

            $pets = array_merge($pets, $this->cards->forAll($results));
        }

        $this->logVisit();

        return view('map', [
            'apikey' => config('services.google.apikey-js'),
            'pets' => $pets,
            'viewCenter' => self::DEFAULT_CENTER,
        ]);
    }

    private function logVisit(): void
    {
        if (! auth()->check()) {
            return;
        }

        activity()
            ->causedBy(auth()->user())
            ->withProperties(['type' => 'info'])
            ->log('visitó el mapa de mascotas reportadas');
    }
}
