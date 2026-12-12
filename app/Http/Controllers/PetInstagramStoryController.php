<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PetInstagramStoryController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Pet $pet, Request $request): Response
    {
        $pet->load(['lostPet', 'foundPet', 'seenPet']);

        $post = $pet->getPostModel();

        if (! $post) {
            abort(404, 'Esta mascota no tiene una publicación asociada.');
        }

        $postType = match (get_class($post)) {
            LostPet::class => 'lost',
            FoundPet::class => 'found',
            SeenPet::class => 'seen',
            default => 'unknown',
        };

        $titleText = match ($postType) {
            'lost' => 'BUSCAMOS A',
            'found' => 'ENCONTRAMOS A',
            'seen' => 'AVISTADO',
            default => '',
        };

        $profileId = "#{$pet->id}";

        $imageUrl = $post->getPictureURL();
        $friendlyArea = $post->location->friendly_area;
        $genderText = $pet->getGenderText();

        if (auth()->check()) {
            activity()
                ->causedBy(auth()->user())
                ->performedOn($pet)
                ->withProperties(['type' => 'info'])
                ->log('visitó la página de Instagram Story');
        }

        return response()->view('pets.instagram-story', [
            'pet' => $pet,
            'post' => $post,
            'postType' => $postType,
            'titleText' => $titleText,
            'profileId' => $profileId,
            'imageUrl' => $imageUrl,
            'friendlyArea' => $friendlyArea,
            'genderText' => $genderText,
        ]);
    }
}
