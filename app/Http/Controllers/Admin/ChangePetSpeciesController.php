<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangePetSpecies;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeSpeciesRequest;
use App\Models\Pet;
use App\Utils\Enums\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChangePetSpeciesController extends Controller
{
    public function __construct(private ChangePetSpecies $changePetSpecies)
    {
        //
    }

    public function show(Pet $pet): View
    {
        $this->authorize('manage posts');

        $post = $pet->getCasePost();
        $currentSpecies = Species::tryFrom((string) $pet->species);

        return view('admin.species.change', [
            'title' => "Mascota #{$pet->id}",
            'name' => $pet->name,
            'thumbnailUrl' => $post?->getThumbnailURL(),
            'currentSpecies' => $currentSpecies,
            'breed' => $pet->breed,
            'speciesOptions' => Species::choicesExcept($currentSpecies),
            'isPublished' => $post !== null,
            'action' => route('admin.pets.species', $pet),
            'cancelUrl' => route('admin.pets.edit', $pet),
        ]);
    }

    public function update(ChangeSpeciesRequest $request, Pet $pet): RedirectResponse
    {
        $summary = $this->changePetSpecies->forPet($pet, $request->species(), $request->validated('reason'));

        return redirect()
            ->route('admin.pets.edit', $pet)
            ->with('status', $this->changePetSpecies->describe($request->species(), $summary));
    }
}
