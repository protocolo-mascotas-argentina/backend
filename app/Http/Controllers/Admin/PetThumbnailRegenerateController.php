<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RegeneratePetThumbnails;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;

class PetThumbnailRegenerateController extends Controller
{
    public function store(Pet $pet, RegeneratePetThumbnails $regenerator): RedirectResponse
    {
        if (! $regenerator->execute($pet)) {
            return redirect()->back()->withErrors(['error' => 'No se pudieron regenerar las miniaturas.']);
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('regeneró miniaturas');

        return redirect()->back()->with('success', 'Miniaturas regeneradas correctamente.');
    }
}
