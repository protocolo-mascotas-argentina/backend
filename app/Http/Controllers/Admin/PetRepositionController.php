<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;

class PetRepositionController extends Controller
{
    public function edit(Pet $pet)
    {
        $this->authorize('reposition post');

        $location = $pet->getPostModel()->location;
        $coordinates = $location->getCoordinatesString();

        return view('forms.reposition.form', [
            'pet' => $pet,
            'location' => $location,
            'coordinates' => $coordinates,
        ]);
    }

    public function update(Request $request)
    {
        $this->authorize('reposition post');

        $validated = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'reason' => ['required', 'string'],
            'coordinates' => ['required', 'regex:/^-?\d{1,2}\.\d+,\s*-?\d{1,3}\.\d+$/'],
        ]);

        $reason = $validated['reason'];

        [$lat, $lng] = array_map('trim', explode(',', $validated['coordinates']));

        $pet = Pet::findOrFail($validated['pet_id']);

        $location = $pet->getPostModel()->location;
        $oldCoordinates = $location->getCoordinatesString();

        $location->lat = floatval($lat);
        $location->lng = floatval($lng);
        $location->accuracy = 'MANUAL';
        $location->save();

        $newCoordinates = $location->getCoordinatesString();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties([
                'type' => 'info',
                'old_coordinates' => $oldCoordinates,
                'new_coordinates' => $newCoordinates,
            ])
            ->log("reubicó coordenadas geográficas con motivo '{$reason}'");

        return redirect()->route('admin.pets.edit-location', $pet)->with('status', 'Ubicación actualizada correctamente.');
    }
}
