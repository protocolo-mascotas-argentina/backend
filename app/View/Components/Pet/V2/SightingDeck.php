<?php

namespace App\View\Components\Pet\V2;

use App\Models\Pet;
use App\Models\PetSightseeing;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * "Avistajes posibles" on a lost pet's page: street sightings the engine found
 * alike, freshest first with the urgent ones on top, open to community votes.
 *
 * Capped at {@see self::LIMIT} cards: an old post in a busy area can gather
 * hundreds of plausible sightings, and the stale ones are not worth the page.
 */
class SightingDeck extends Component
{
    public const LIMIT = 12;

    /** @var Collection<int, PetSightseeing> */
    public Collection $sightings;

    public int $total = 0;

    /** @var array<int, string|null> */
    public array $votedInit;

    public bool $isAuth;

    public string $subtitle;

    public function __construct(public Pet $pet)
    {
        $lostPet = $pet->lostPet;
        $this->sightings = collect();

        if ($lostPet !== null) {
            $this->total = $lostPet->possibleSightings()->count();
            $this->sightings = $this->total === 0 ? collect() : $lostPet->possibleSightings()
                ->with([
                    'seenPet.petable.media',
                    'seenPet.location',
                    'seenPet.user.profile.media',
                    'counterpartPhotoSimilarities' => fn ($query) => $query->where('lost_pet_id', $lostPet->id),
                ])
                ->freshestFirst()
                ->limit(self::LIMIT)
                ->get()
                ->sortBy([
                    fn (PetSightseeing $a, PetSightseeing $b): int => $b->isUrgent() <=> $a->isUrgent(),
                    fn (PetSightseeing $a, PetSightseeing $b): int => $b->seenPet->seen_at <=> $a->seenPet->seen_at,
                ])
                ->values();
        }

        $name = $pet->name ?: 'esta mascota';
        $this->subtitle = "Personas que vieron por la calle una mascota parecida a {$name}. Los recientes son urgentes.";

        $user = auth()->user();
        $this->isAuth = $user !== null;
        $votes = PetSightseeing::votesBy($user, $this->sightings->pluck('id'));
        $this->votedInit = $this->sightings
            ->mapWithKeys(fn (PetSightseeing $sighting): array => [$sighting->id => $votes[$sighting->id] ?? null])
            ->all();
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.sighting-deck');
    }
}
