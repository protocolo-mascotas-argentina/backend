<?php

namespace App\Actions;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\Geo\RadiusCalc;
use App\Services\Process\PetCompare\PetCompare;
use Exception;

class ComparePetPair
{
    private const DEFAULT_RADIUS = 60;

    public function __construct(
        private PetCompare $petCompare,
        private DistanceCalc $distanceCalc,
        private RadiusCalc $radiusCalc,
    ) {
        // ...
    }

    public function betweenLostAndFound(LostPet $lostPet, FoundPet $foundPet): PetComparison
    {
        [$score, $match, $distance] = $this->score($lostPet, $foundPet);

        return PetComparison::updateOrCreate([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
        ], [
            'score' => $score,
            'match' => $match,
            'version' => $this->petCompare->getVersion(),
            'distance' => intval($distance),
        ]);
    }

    public function betweenLostAndSeen(LostPet $lostPet, SeenPet $seenPet): PetSightseeing
    {
        [$score, $match, $distance] = $this->score($lostPet, $seenPet);

        return PetSightseeing::updateOrCreate([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
        ], [
            'score' => $score,
            'match' => $match,
            'version' => $this->petCompare->getVersion(),
            'distance' => intval($distance),
        ]);
    }

    /**
     * @return array{0: float, 1: float, 2: ?float}
     */
    private function score(LostPet $lostPet, FoundPet|SeenPet $counterpart): array
    {
        $radius = $this->radiusCalc->determine($lostPet, self::DEFAULT_RADIUS);

        try {
            $distance = $this->distanceCalc->calculate(
                $lostPet->location->lat,
                $lostPet->location->lng,
                $counterpart->location->lat,
                $counterpart->location->lng,
            );
        } catch (Exception $e) {
            logger()->error("Distance Calculation Error: {$e->getMessage()}");
            $distance = null;
        }

        $score = $this->petCompare->getScore($lostPet->petable, $counterpart->petable, $distance, $radius);
        $match = $this->petCompare->getMatchPercentage($score);

        return [$score, $match, $distance];
    }
}
