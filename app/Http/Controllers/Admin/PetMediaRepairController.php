<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RepairPetMedia;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;

class PetMediaRepairController extends Controller
{
    public function store(Pet $pet, RepairPetMedia $repairer): RedirectResponse
    {
        if (! $repairer->execute($pet)) {
            return redirect()->back()->withErrors(['error' => 'No hubo nada que reparar en las imágenes.']);
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('reparó las imágenes');

        return redirect()->back()->with('success', 'Imágenes reparadas correctamente.');
    }
}
