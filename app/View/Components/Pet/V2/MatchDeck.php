<?php

namespace App\View\Components\Pet\V2;

use App\Models\Pet;
use App\Models\PetComparison;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class MatchDeck extends Component
{
    public Collection $matches;

    public array $votedInit;

    public bool $isAuth;

    public string $subtitle;

    public function __construct(public Pet $pet)
    {
        $this->matches = ($pet->lostPet ?? $pet->foundPet)?->similars?->loadMissing(['counterpartPhotoSimilarities', 'lostPet.petable.media', 'foundPet.petable.media']) ?? collect();

        $candidates = $pet->foundPet ? 'mascotas perdidas' : 'mascotas encontradas';
        $name = $pet->name ?: 'esta mascota';
        $this->subtitle = "El motor detectó estas {$candidates} que se parecen a {$name}. Ayudanos a confirmar.";

        $user = auth()->user();
        $this->isAuth = ! is_null($user);
        $votes = PetComparison::votesBy($user, $this->matches->pluck('id'));
        $this->votedInit = $this->matches->mapWithKeys(fn ($comparison) => [
            $comparison->id => $votes[$comparison->id] ?? null,
        ])->all();
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.match-deck');
    }
}
