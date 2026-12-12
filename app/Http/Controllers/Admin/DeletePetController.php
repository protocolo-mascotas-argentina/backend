<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeletePetPost;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeletePetController extends Controller
{
    public function __construct(private DeletePetPost $deletePetPost)
    {
        //
    }

    public function show(Pet $pet): View
    {
        $this->authorize('manage posts');

        return view('admin.pets.delete', [
            'pet' => $pet,
            'thumbnailUrl' => $pet->getPostModel()?->getThumbnailURL(),
        ]);
    }

    public function destroy(Pet $pet, Request $request): RedirectResponse
    {
        $this->authorize('manage posts');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'confirmation' => ['required', 'string', 'in:ELIMINAR'],
        ], [
            'confirmation.in' => 'Debes escribir ELIMINAR para confirmar.',
        ]);

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'reason' => $validated['reason'],
                'pet_id' => $pet->id,
                'pet_name' => $pet->name,
            ])
            ->log("eliminó la mascota #{$pet->id} y todo su contenido relacionado con motivo '{$validated['reason']}'");

        $this->deletePetPost->execute($pet);

        return redirect()
            ->route('admin.pets.index')
            ->with('status', 'Mascota y contenido relacionado eliminados.');
    }
}
