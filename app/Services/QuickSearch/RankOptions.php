<?php

namespace App\Services\QuickSearch;

use App\Enums\PetPostKind;
use Illuminate\Http\Request;

/**
 * What a user changed on the results page without typing a new search: which
 * kinds of post to show, how far to reach, and whether to widen the search.
 * Reranking with these never runs the parser, so it never costs the quota.
 */
final class RankOptions
{
    /**
     * @param  array<int, PetPostKind>|null  $kinds
     */
    public function __construct(
        public readonly ?array $kinds = null,
        public readonly ?float $radiusKm = null,
        public readonly bool $expand = false,
        public readonly ?float $viewerLat = null,
        public readonly ?float $viewerLng = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $kinds = collect((array) $request->query('tipos', []))
            ->map(fn ($kind): ?PetPostKind => PetPostKind::tryFrom((string) $kind))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $radius = $request->query('radio');
        $lat = $request->query('lat');
        $lng = $request->query('lng');

        return new self(
            kinds: $kinds === [] ? null : $kinds,
            radiusKm: is_numeric($radius) ? max(PlaceResolver::MIN_RADIUS_KM, min(PlaceResolver::MAX_RADIUS_KM * 2, (float) $radius)) : null,
            expand: $request->boolean('ampliar'),
            viewerLat: is_numeric($lat) && abs((float) $lat) <= 90 ? (float) $lat : null,
            viewerLng: is_numeric($lng) && abs((float) $lng) <= 180 ? (float) $lng : null,
        );
    }
}
