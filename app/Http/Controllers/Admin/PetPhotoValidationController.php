<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;

class PetPhotoValidationController extends Controller
{
    public function edit(Pet $pet)
    {
        $this->authorize('edit pet');

        $pet->load(['lostPet', 'foundPet', 'seenPet']);
        $postModel = $pet->getPostModel();

        return view('admin.pets.photo-validation.edit', [
            'pet' => $pet,
            'postModel' => $postModel,
        ]);
    }

    public function invalidate(Request $request, Pet $pet)
    {
        $this->authorize('edit pet');

        $validated = $request->validate([
            'reason' => 'required|string|min:10|max:1000',
        ], [
            'reason.required' => 'Debés proporcionar una razón para rechazar la foto.',
            'reason.min' => 'La razón debe tener al menos 10 caracteres.',
            'reason.max' => 'La razón no puede exceder 1000 caracteres.',
        ]);

        $pet->markPhotoAsInvalid($validated['reason']);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties([
                'reason' => $validated['reason'],
                'type' => 'warning',
            ])
            ->log('marcó foto como inválida');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Foto marcada como inválida correctamente',
            ]);
        }

        return redirect()->back()->with('success', 'Foto marcada como inválida correctamente');
    }

    public function approve(Pet $pet)
    {
        $this->authorize('edit pet');

        $pet->clearInvalidPhoto();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'success'])
            ->log('aprobó foto (removió marca de inválida)');

        return redirect()->back()->with('success', 'Foto aprobada correctamente');
    }
}
