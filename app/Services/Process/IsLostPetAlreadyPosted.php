<?php

namespace App\Services\Process;

use App\Models\LostPet;
use App\Models\Pet;
use Carbon\Carbon;

class IsLostPetAlreadyPosted
{
    public function check(string $species, string $petName, string $petGender, ?int $breedId, Carbon $date): bool
    {
        return $this->find($species, $petName, $petGender, $breedId, $date) !== null;
    }

    /**
     * The lost post this one would repeat: same species, name and sex (and
     * breed, when known), lost the same day.
     */
    public function find(string $species, string $petName, string $petGender, ?int $breedId, Carbon $date): ?LostPet
    {
        $query = Pet::where('species', $species)
            ->where('name', trim($petName))
            ->where('gender', trim($petGender));

        if (! is_null($breedId)) {
            $query->where('breed_id', $breedId);
        }

        $query->whereHas('lostPet', function ($q) use ($date) {
            $q->whereDate('lost_at', $date);
        });

        return $query->with('lostPet')->first()?->lostPet;
    }
}
