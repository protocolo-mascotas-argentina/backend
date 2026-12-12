<?php

namespace App\Services\Feed\Formatters;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Spatie\Activitylog\Models\Activity;

class PetSupportFormatter extends BaseActivityFormatter
{
    public function format(Activity $activity): array
    {
        $supportable = null;
        $pet = null;
        $photo = null;
        $url = '#';
        $causer = $activity->causer;

        if ($activity->subject instanceof LostPet || $activity->subject instanceof FoundPet || $activity->subject instanceof SeenPet) {
            $supportable = $activity->subject;

            // Ensure relationships are loaded to avoid N+1 queries
            if (! $supportable->relationLoaded('petable')) {
                $supportable->load('petable');
            }
            if (! $supportable->relationLoaded('location')) {
                $supportable->load('location');
            }

            $pet = $supportable->petable;

            // Get photo from post model (handles both legacy storage and Media Library)
            $photo = $supportable->getThumbnailURL();

            if ($pet) {
                $url = route('pet.profile', $pet->id);
            }
        }

        $postTitle = $supportable?->getPostTitle() ?? 'Publicación';
        $userName = $causer?->name ?? 'Alguien';

        return [
            'type' => 'support',
            'pet_id' => $pet?->id ?? '',
            'url' => $url,
            'title' => $postTitle,
            'zone' => $supportable?->location?->friendly_area ?? '',
            'description' => $userName.' dio su apoyo solidario a esta publicación 💗',
            'photo' => $photo,
            'status' => 'Apoyo Solidario',
            'timestamp' => $activity->created_at->toISOString(),
            'timestamp_human' => $activity->created_at->diffForHumans(),
        ];
    }
}
