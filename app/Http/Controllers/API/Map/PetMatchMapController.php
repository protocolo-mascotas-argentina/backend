<?php

namespace App\Http\Controllers\API\Map;

use App\Http\Controllers\Controller;
use App\Models\PetComparison;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;

class PetMatchMapController extends Controller
{
    public function index(MatchingSettings $settings): JsonResponse
    {
        $matches = PetComparison::query()
            ->with(['lostPet.location', 'foundPet.location'])
            ->where('match', '>=', $settings->matchThreshold)
            ->where('votes_balance', '>=', 0)
            ->whereHas('lostPet', fn ($query) => $query->where('status', PostStatus::ACTIVE->value))
            ->whereHas('foundPet', fn ($query) => $query->where('status', PostStatus::ACTIVE->value))
            ->orderByDesc('score')
            ->limit(300)
            ->get()
            ->map(fn (PetComparison $comparison) => $this->formatMatch($comparison))
            ->filter()
            ->values();

        return response()->json(['matches' => $matches]);
    }

    protected function formatMatch(PetComparison $comparison): ?array
    {
        $lost = $comparison->lostPet?->location;
        $found = $comparison->foundPet?->location;

        if ($lost === null || $found === null) {
            return null;
        }

        return [
            'id' => $comparison->id,
            'match' => (int) round($comparison->match),
            'url' => $comparison->url,
            'lost' => ['lat' => floatval($lost->lat), 'lng' => floatval($lost->lng)],
            'found' => ['lat' => floatval($found->lat), 'lng' => floatval($found->lng)],
        ];
    }
}
