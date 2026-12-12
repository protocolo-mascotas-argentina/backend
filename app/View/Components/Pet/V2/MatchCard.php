<?php

namespace App\View\Components\Pet\V2;

use App\Models\PetComparison;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class MatchCard extends Component
{
    public int $pct;

    public string $badgeClass;

    public ?int $streetDays;

    public ?string $candidateBreed;

    public function __construct(
        public PetComparison $comparison,
    ) {
        $this->pct = (int) $comparison->match;
        $this->badgeClass = $this->pct >= 80
            ? 'dui-badge-success'
            : ($this->pct >= 65 ? 'dui-badge-warning' : 'dui-badge-neutral');

        $this->streetDays = ($comparison->lostPet->lost_at && $comparison->foundPet->found_at)
            ? (int) $comparison->lostPet->lost_at->diffInDays($comparison->foundPet->found_at)
            : null;

        $this->candidateBreed = $comparison->foundPet->petable?->breed;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.match-card');
    }
}
