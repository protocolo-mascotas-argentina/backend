<?php

namespace App\Services\Feed\Formatters;

use App\Models\Pet;
use Spatie\Activitylog\Models\Activity;

class BaseActivityFormatter
{
    public function format(Activity $activity): array
    {
        $photo = null;
        $url = '#';
        $pet = null;
        $post = null;

        if ($activity->subject instanceof Pet) {
            /** @var Pet $pet */
            $pet = $activity->subject;

            $post = $pet->getPostModel();

            $photo = $post?->getThumbnailURL();

            $url = route('pet.profile', $pet->id);
        }

        $type = $this->detectActivityType($activity, $post);

        // Get status label safely
        $statusLabel = null;
        if ($post && $post->status) {
            $statusLabel = is_object($post->status) && method_exists($post->status, 'getLabel')
                ? $post->status->getLabel()
                : $post->status;
        }

        return [
            'type' => $type,
            'pet_id' => $pet?->id ?? '',
            'url' => $url,
            'title' => $post?->getPostTitle() ?? '',
            'zone' => $post?->location?->friendly_area ?? '',
            'description' => $activity->causer?->name.' '.$activity->description,
            'photo' => $photo,
            'status' => $statusLabel,
            'timestamp' => $activity->created_at->toISOString(),
            'timestamp_human' => $activity->created_at->diffForHumans(),
        ];
    }

    protected function detectActivityType(Activity $activity, $post = null): string
    {
        $description = strtolower($activity->description);

        // Check post type if available
        if ($post) {
            $postClass = get_class($post);

            // Check for reunited status first (status is stored as string)
            $statusValue = is_object($post->status) && property_exists($post->status, 'value')
                ? $post->status->value
                : $post->status;

            if ($statusValue === 'R') {
                return 'reunited';
            }

            // Determine type based on post model
            if (str_contains($postClass, 'LostPet')) {
                return 'lost';
            }
            if (str_contains($postClass, 'FoundPet')) {
                return 'found';
            }
            if (str_contains($postClass, 'SeenPet')) {
                return 'seen';
            }
        }

        // Fallback to description analysis
        if (str_contains($description, 'perdid')) {
            return 'lost';
        }
        if (str_contains($description, 'encontr')) {
            return 'found';
        }
        if (str_contains($description, 'avist')) {
            return 'seen';
        }
        if (str_contains($description, 'reuni')) {
            return 'reunited';
        }

        return 'generic';
    }
}
