<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\PetComparison;
use App\Settings\MatchingSettings;
use App\Utils\SEO\SEOManager;

// use Illuminate\Http\Request;

class ComparisonsController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index(Pet $pet)
    {
        $petComparisonQuery = PetComparison::query()
            ->with(['lostPet.petable.media', 'foundPet.petable.media'])
            ->orderBy('score', 'desc');

        if ($reportable = $pet->lostPet) {
            $petComparisonQuery->where('lost_pet_id', $reportable->id);
        } elseif ($reportable = $pet->foundPet) {
            $petComparisonQuery->where('found_pet_id', $reportable->id);
        } else {
            $petComparisonQuery->whereRaw('1 = 0');
        }

        $petComparisons = $petComparisonQuery->simplePaginate();

        $scoreTreshold = app(MatchingSettings::class)->comparisonThreshold;

        $this->seoManager->apply('Comparativas de animales perdidos vs encontrados');
        $this->seoManager->noIndex();

        return view('comparisons.index', [
            'pet' => $pet,
            'petComparisons' => $petComparisons,
            'scoreTreshold' => $scoreTreshold,
        ]);
    }
}
