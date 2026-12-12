<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ComparePetPair;
use App\Http\Controllers\Controller;
use App\Http\Requests\FindPetComparisonRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PetComparisonFinderController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage posts');

        return view('admin.comparisons.find');
    }

    public function find(FindPetComparisonRequest $request): RedirectResponse|View
    {
        $this->authorize('manage posts');

        $pair = $this->resolvePair(
            Pet::find($request->integer('mmn1')),
            Pet::find($request->integer('mmn2')),
        );

        if (isset($pair['error'])) {
            return redirect()->back()->withInput()->withErrors(['mmn1' => $pair['error']]);
        }

        $existing = $this->findExisting($pair);

        if ($existing) {
            return redirect()->route($pair['route'], $existing);
        }

        return view('admin.comparisons.confirm', [
            'type' => $pair['type'],
            'lostPet' => $pair['lostPet'],
            'counterpart' => $pair['counterpart'],
            'mmn1' => $request->integer('mmn1'),
            'mmn2' => $request->integer('mmn2'),
        ]);
    }

    public function trigger(FindPetComparisonRequest $request, ComparePetPair $comparePetPair): RedirectResponse
    {
        $this->authorize('manage posts');

        $pair = $this->resolvePair(
            Pet::find($request->integer('mmn1')),
            Pet::find($request->integer('mmn2')),
        );

        if (isset($pair['error'])) {
            return redirect()->route('admin.comparisons.find.index')->withErrors(['mmn1' => $pair['error']]);
        }

        if ($pair['type'] === 'comparison') {
            $comparison = $comparePetPair->betweenLostAndFound($pair['lostPet'], $pair['counterpart']);
        } else {
            $comparison = $comparePetPair->betweenLostAndSeen($pair['lostPet'], $pair['counterpart']);
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($comparison)
            ->withProperties(['type' => 'info'])
            ->log('generó comparativa manualmente');

        return redirect()->route($pair['route'], $comparison)
            ->with('success', 'Comparativa generada correctamente.');
    }

    /**
     * @return array{type: string, route: string, lostPet: LostPet, counterpart: FoundPet|SeenPet}|array{error: string}
     */
    private function resolvePair(Pet $petA, Pet $petB): array
    {
        foreach ([[$petA, $petB], [$petB, $petA]] as [$lostCandidate, $otherCandidate]) {
            $lostPet = $lostCandidate->lostPet;

            if (! $lostPet) {
                continue;
            }

            if ($foundPet = $otherCandidate->foundPet) {
                return [
                    'type' => 'comparison',
                    'route' => 'pet.matches.show',
                    'lostPet' => $lostPet,
                    'counterpart' => $foundPet,
                ];
            }

            if ($seenPet = $otherCandidate->seenPet) {
                return [
                    'type' => 'sightseeing',
                    'route' => 'pet.sightseeings.show',
                    'lostPet' => $lostPet,
                    'counterpart' => $seenPet,
                ];
            }
        }

        return ['error' => 'La combinación no es válida. Se requiere un caso Perdido y un caso Encontrado o Avistado.'];
    }

    /**
     * @param  array{type: string, lostPet: LostPet, counterpart: FoundPet|SeenPet}  $pair
     */
    private function findExisting(array $pair): PetComparison|PetSightseeing|null
    {
        if ($pair['type'] === 'comparison') {
            return PetComparison::where('lost_pet_id', $pair['lostPet']->id)
                ->where('found_pet_id', $pair['counterpart']->id)
                ->first();
        }

        return PetSightseeing::where('lost_pet_id', $pair['lostPet']->id)
            ->where('seen_pet_id', $pair['counterpart']->id)
            ->first();
    }
}
