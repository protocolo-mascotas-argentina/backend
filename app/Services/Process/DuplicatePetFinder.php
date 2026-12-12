<?php

namespace App\Services\Process;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DuplicatePetFinder
{
    /**
     * Find duplicate pets based on species, name, gender, and breed_id.
     */
    public function findExistingDuplicates(): Collection
    {
        return Pet::query()
            ->select('species', 'name', 'gender', 'breed_id')
            ->groupBy('species', 'name', 'gender', 'breed_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();
    }

    /**
     * Find detailed duplicate records based on identified duplicate attributes.
     */
    public function getDetailedDuplicates(): Collection
    {
        $duplicates = $this->findExistingDuplicates();

        return Pet::where(function (Builder $query) use ($duplicates) {
            foreach ($duplicates as $duplicate) {
                $query->orWhere(function (Builder $subQuery) use ($duplicate) {
                    $subQuery->where('species', $duplicate->species)
                        ->where('name', $duplicate->name)
                        ->where('gender', $duplicate->gender)
                        ->where('breed_id', $duplicate->breed_id);
                });
            }
        })->get();
    }
}
