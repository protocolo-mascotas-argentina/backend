<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Http\JsonResponse;

class PetComparisonApiController extends Controller
{
    public function index(Pet $pet): JsonResponse
    {
        $postModel = $pet->getPostModel();

        if (! $postModel) {
            return response()->json(['comparisons' => []]);
        }

        if ($postModel instanceof SeenPet) {
            return response()->json(['comparisons' => []]);
        }

        $comparisons = $postModel->comparisons()
            ->with(['lostPet.petable', 'foundPet.petable'])
            ->orderByDesc('score')
            ->limit(15)
            ->get()
            ->map(function ($comparison) {
                return [
                    'id' => $comparison->id,
                    'score' => $comparison->score,
                    'match' => $comparison->match,
                    'votes_balance' => $comparison->votes_balance,
                    'link' => route('pet.matches.show', $comparison),
                    'lostPet' => [
                        'name' => $comparison->lostPet->pet_name ?? 'Sin nombre',
                        'thumbnail' => $comparison->lostPet?->getThumbnailURL(),
                    ],
                    'foundPet' => [
                        'name' => $comparison->foundPet->pet_name ?? 'Sin nombre',
                        'thumbnail' => $comparison->foundPet?->getThumbnailURL(),
                    ],
                ];
            })
            ->values();

        return response()->json(['comparisons' => $comparisons]);
    }
}
