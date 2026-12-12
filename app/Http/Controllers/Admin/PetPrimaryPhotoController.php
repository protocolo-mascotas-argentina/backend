<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PetPrimaryPhotoController extends Controller
{
    public function update(Request $request, Pet $pet): JsonResponse
    {
        if (! $pet->canSetPrimaryPhotoBy($request->user())) {
            return response()->json(['message' => 'No tenés permiso para cambiar la foto principal.'], 403);
        }

        $request->validate([
            'media_id' => ['required', 'integer'],
        ]);

        $mediaItems = $pet->allPhotos();
        $selected = $mediaItems->firstWhere('id', $request->media_id);

        if (! $selected) {
            return response()->json(['message' => 'La foto seleccionada no pertenece a esta mascota.'], 422);
        }

        $orderedIds = $mediaItems
            ->sortBy('order_column')
            ->pluck('id')
            ->reject(fn ($id): bool => $id === $selected->id)
            ->prepend($selected->id)
            ->values()
            ->all();

        Media::setNewOrder($orderedIds);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['media_id' => $selected->id, 'type' => 'info'])
            ->log('cambió la foto principal');

        logger()->info("Set primary photo: PET_ID='{$pet->id}' MEDIA_ID='{$selected->id}'");

        return response()->json(['message' => 'Foto principal actualizada correctamente.']);
    }
}
