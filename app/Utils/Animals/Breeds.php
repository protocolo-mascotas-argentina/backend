<?php

namespace App\Utils\Animals;

use App\Models\Breed;
use App\Utils\Enums\Species;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Breeds
{
    public function getValues(Species $species): Collection
    {
        return Cache::remember("breeds_for_{$species->value}", 86400, function () use ($species) {
            $query = Breed::query()->canonical();

            logger()->info("Filtering breeds with {$species->value}");
            if (in_array($species->value, [Species::DOG->value, Species::CAT->value])) {
                logger()->info('Filter applied');
                $query->where('species', $species->value);
            }

            return $query
                ->orderBy('name', 'asc')
                ->orderBy('popularity', 'desc')
                ->pluck('name', 'id');
        });
    }
}
