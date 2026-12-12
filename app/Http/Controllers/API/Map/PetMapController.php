<?php

namespace App\Http\Controllers\API\Map;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Services\Posts\PetPostCard;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetMapController extends Controller
{
    /**
     * Pins the map will draw at once. Past this the viewport is too wide to be
     * useful and the browser starts to struggle, so the client is told the
     * answer was cut short and asks again once the user zooms in.
     */
    protected const MAX_RESULTS = 500;

    private const DEFAULT_CENTER = ['lat' => -34.634782871960454, 'lng' => -58.47361070091693];

    public function __construct(
        private readonly PetPostQuery $petPosts,
        private readonly PetPostCard $cards,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $northEast = json_decode((string) $request->get('northEast'), true);
        $southWest = json_decode((string) $request->get('southWest'), true);

        $latitude = ($northEast['lat'] + $southWest['lat']) / 2;
        $longitude = ($northEast['lng'] + $southWest['lng']) / 2;
        $radius = $this->calculateHaversineDistance($latitude, $longitude, $northEast['lat'], $northEast['lng']);

        $pets = [];

        foreach (PetPostKind::cases() as $kind) {
            $remaining = self::MAX_RESULTS - count($pets);

            if ($remaining <= 0) {
                break;
            }

            $results = $this->petPosts->results(
                PetPostFilters::activeOfKind($kind, $latitude, $longitude, $radius, $remaining)
            );

            $pets = array_merge($pets, $this->cards->forAll($results));
        }

        return response()->json([
            'pets' => $pets,
            'truncated' => count($pets) >= self::MAX_RESULTS,
            'limit' => self::MAX_RESULTS,
            'viewCenter' => self::DEFAULT_CENTER,
        ]);
    }

    protected function calculateHaversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
