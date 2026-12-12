<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ClassifyPetMedia;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClassifyPetMediaRequest;
use App\Models\Pet;
use App\Services\Media\MediaGate;
use Illuminate\Http\JsonResponse;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Inline classification from the pet page: an operator looking at the case says
 * what the image shows and who may see it, without leaving the case.
 */
class PetMediaClassificationController extends Controller
{
    public function __construct(
        private readonly ClassifyPetMedia $classifyPetMedia,
        private readonly MediaGate $gate,
    ) {}

    public function update(ClassifyPetMediaRequest $request, Pet $pet, Media $media): JsonResponse
    {
        if ((int) $media->model_id !== $pet->id || $media->model_type !== $pet->getMorphClass()) {
            return response()->json(['message' => 'La imagen no pertenece a esta mascota.'], 422);
        }

        $classification = $this->classifyPetMedia->execute(
            $media,
            $request->category(),
            $request->visibility(),
            $request->user(),
        );

        $media->refresh();

        return response()->json([
            'message' => 'Imagen reclasificada.',
            'media_id' => $media->id,
            'category' => $classification->category->value,
            'category_label' => $classification->category->shortLabel(),
            'visibility' => $classification->visibility->value,
            'visibility_label' => $classification->visibility->label(),
            'visibility_badge' => $classification->visibility->badgeClass(),
            'url' => $this->gate->url($media),
            'thumb' => $this->gate->url($media, 'thumb'),
        ]);
    }
}
