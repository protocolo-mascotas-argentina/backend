<?php

namespace App\Services\QuickSearch;

use App\Enums\PetPostKind;
use App\Models\QuickSearch;
use App\Services\Posts\PetPostFilters;

/**
 * "Refinar con filtros": opens the advanced search with what the quick search
 * understood already filled in, using the query string the advanced search
 * reads through {@see PetPostFilters::fromSearchRequest()}.
 */
class SearchFiltersBridge
{
    public function url(QuickSearch $search, PetPostKind $kind, ?float $radiusKm = null): string
    {
        $parsed = $search->parsedQuery()->completedWith($search->image_attributes ?? []);

        $query = array_filter([
            'condition' => $kind->value,
            'species' => $parsed->species,
            'gender' => $parsed->gender,
            'size' => $parsed->size,
            'coat_length' => $parsed->coatLength,
            'coat_color_1' => $parsed->coatColors[0] ?? null,
            'coat_color_2' => $parsed->coatColors[1] ?? null,
            'latitude' => $search->center_lat,
            'longitude' => $search->center_lng,
            'radius' => $search->center_lat !== null ? (int) ceil($radiusKm ?? (float) $search->radius_km) : null,
            'day' => $parsed->eventDate?->format('d'),
            'month' => $parsed->eventDate?->format('m'),
            'year' => $parsed->eventDate?->format('Y'),
            'extended_mode' => '1',
        ], fn ($value): bool => $value !== null && $value !== '');

        return route('search-pets.index', $query);
    }
}
