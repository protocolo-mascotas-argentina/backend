<?php

namespace App\Services\Feed\Formatters;

use App\Models\Pet;
use Spatie\Activitylog\Models\Activity;

class HitFormatter extends BaseActivityFormatter
{
    public function format(Activity $activity): array
    {
        $properties = $activity->properties->toArray();

        $pet = null;
        $post = null;
        $photo = null;
        $url = '#';
        $causer = $activity->causer;

        if ($activity->subject instanceof Pet) {
            /** @var Pet $pet */
            $pet = $activity->subject;

            $post = $pet->getPostModel();

            $photo = $post?->getThumbnailURL();

            $url = route('pet.profile', $pet->id);
        }

        return [
            'type' => 'hit',
            'pet_id' => $pet?->id ?? '',
            'url' => $url,
            'title' => $post?->getPostTitle() ?? '',
            'zone' => $post?->location?->friendly_area ?? '',
            'description' => $causer?->name.' '.$activity->description,
            'photo' => $photo,
            'status' => null,
            'timestamp' => $activity->created_at->toISOString(),
            'timestamp_human' => $activity->created_at->diffForHumans(),
        ];
    }
}
