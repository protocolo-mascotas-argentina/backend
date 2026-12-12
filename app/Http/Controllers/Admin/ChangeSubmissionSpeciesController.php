<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangePetSpecies;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeSpeciesRequest;
use App\Models\FormSubmission;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChangeSubmissionSpeciesController extends Controller
{
    public function __construct(private ChangePetSpecies $changePetSpecies)
    {
        //
    }

    public function show(FormSubmission $formSubmission): View|RedirectResponse
    {
        $this->authorize('manage posts');

        if (! $formSubmission->hasSpecies()) {
            return redirect()
                ->route('admin.submissions.index')
                ->with('error', "El tipo {$formSubmission->typeLabel()} no tiene una especie que corregir.");
        }

        $pet = $formSubmission->casePet();
        $currentSpecies = $pet !== null
            ? Species::tryFrom((string) $pet->species)
            : FormType::from((string) $formSubmission->type)->species();

        return view('admin.species.change', [
            'title' => "Formulario {$formSubmission->event_id}",
            'name' => $pet->name ?? $formSubmission->fromPayload('pet_name'),
            'thumbnailUrl' => $formSubmission->casePost()?->getThumbnailURL() ?? $formSubmission->getThumbnailURL(),
            'currentSpecies' => $currentSpecies,
            'breed' => $pet->breed ?? $formSubmission->fromPayload('pet_breed'),
            'speciesOptions' => Species::choicesExcept($currentSpecies),
            'isPublished' => $pet !== null,
            'action' => route('admin.submissions.species', $formSubmission),
            'cancelUrl' => route('admin.submissions.index'),
        ]);
    }

    public function update(ChangeSpeciesRequest $request, FormSubmission $formSubmission): RedirectResponse
    {
        if (! $formSubmission->hasSpecies()) {
            return redirect()
                ->route('admin.submissions.index')
                ->with('error', "El tipo {$formSubmission->typeLabel()} no tiene una especie que corregir.");
        }

        $summary = $this->changePetSpecies->forSubmission($formSubmission, $request->species(), $request->validated('reason'));

        return redirect()
            ->route('admin.submissions.index')
            ->with('status', $this->changePetSpecies->describe($request->species(), $summary));
    }
}
