<?php

namespace App\Http\Controllers;

use App\Actions\ApplyMediaWatermark;
use App\Contracts\Heartbeatable;
use App\Enums\PetPostAbility;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostPhotoController extends Controller
{
    public function __invoke(Request $request, Pet $pet, ApplyMediaWatermark $watermarkApplier): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|max:'.((int) config('biz.form_photos.max_size_mb') * 1024),
            'slot' => 'required|in:frente,lateral-izquierdo,lateral-derecho,lomo,panza,cola,patas-delanteras,patas-traseras',
        ]);

        $post = $pet->getPostModel();
        $user = auth()->user();

        if (! $post || (! $user->can('upload pet media') && ! $user->can(PetPostAbility::Manage, $post))) {
            logger()->warning("DENIED PHOTO UPLOAD user {$user->id} pet {$pet->id} on slot {$request->slot}");
            abort(403, 'Unauthorized');
        }

        $maxMediaCount = 8;

        $totalMedia = $pet->media()->count();
        if ($totalMedia >= $maxMediaCount) {
            logger()->info("MAX MEDIA LIMIT: User {$user->id} tried to upload more than {$maxMediaCount} files for pet {$pet->id}");

            return response()->json(['error' => 'Límite máximo de imágenes alcanzado.'], 422);
        }

        logger()->info("User {$user->id} uploaded a photo for pet {$pet->id} on slot {$request->slot}");

        $pet
            ->addMediaFromRequest('image')
            ->usingName($request->slot)
            ->withCustomProperties(['slot' => $request->slot])
            ->toMediaCollection('photos');

        $media = $pet->allPhotos()->where('name', $request->slot)->last();

        // Apply watermark to the uploaded photo and its conversions
        $watermarkApplier->execute($media);

        activity()
            ->causedBy($user)
            ->performedOn($pet)
            ->withProperties([
                'slot' => $request->slot,
                'media_id' => $media->id,
                'media_url' => $media->getUrl(),
            ])
            ->log('adjuntó una foto adicional de mascota');

        if ($post instanceof Heartbeatable && $user->can(PetPostAbility::Manage, $post)) {
            $post->recordHeartbeat();
        }

        return response()->json([
            'url' => $media->getUrl(),
            'thumb_url' => $media->getUrl('thumb'),
        ]);
    }
}
