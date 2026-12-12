<?php

namespace App\View\Components\Pet\V2;

use App\Models\PetSightseeing;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SightingCard extends Component
{
    public int $pct;

    public string $badgeClass;

    public bool $isUrgent;

    public ?float $photoScore;

    public ?string $seenAgo;

    public function __construct(
        public PetSightseeing $sighting,
    ) {
        $this->pct = (int) $sighting->match;
        $this->badgeClass = $this->pct >= 80
            ? 'dui-badge-success'
            : ($this->pct >= 65 ? 'dui-badge-warning' : 'dui-badge-neutral');

        $this->isUrgent = $sighting->isUrgent();

        $this->photoScore = $sighting->photoSimilarityScore();

        $this->seenAgo = $sighting->seenPet?->seen_at?->diffForHumans();
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.sighting-card');
    }
}
