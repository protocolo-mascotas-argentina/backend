<?php

namespace App\View\Components\Community;

use App\Models\SeenPet;
use App\Models\User;
use App\Services\Community\FacePile;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * "Visto por @x" on a sighting: thanks whoever stopped to report it. Renders
 * nothing unless both the sighting and the reporter's profile are public.
 */
class SightingCredit extends Component
{
    public ?User $reporter;

    public function __construct(FacePile $facePile, public ?SeenPet $seenPet = null)
    {
        $this->reporter = $seenPet === null ? null : $facePile->reporter($seenPet);
    }

    public function shouldRender(): bool
    {
        return $this->reporter !== null;
    }

    public function render(): View
    {
        return view('components.community.sighting-credit');
    }
}
