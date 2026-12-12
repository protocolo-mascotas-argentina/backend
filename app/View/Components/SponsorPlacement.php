<?php

namespace App\View\Components;

use App\Contracts\ResolvesZoneSponsor;
use App\Models\Location;
use App\Models\Zone;
use App\Services\Sponsors\SponsorPlacementView;
use App\Services\Sponsors\ZoneResolver;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Renders the sponsor card for a placement, or nothing at all.
 *
 * A page without a canonical zone, or a zone without eligible inventory, simply
 * has no card: no empty advertising container is left behind, and a failure in
 * sponsorship never reaches the surrounding page.
 */
class SponsorPlacement extends Component
{
    public ?SponsorPlacementView $sponsor = null;

    public function __construct(
        public string $placement,
        ?Location $location = null,
        ?Zone $zone = null,
    ) {
        $zone ??= app(ZoneResolver::class)->resolveForLocation($location);

        if ($zone !== null) {
            $this->sponsor = app(ResolvesZoneSponsor::class)->resolve($zone, $placement);
        }
    }

    public function shouldRender(): bool
    {
        return $this->sponsor !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.sponsor-placement');
    }
}
