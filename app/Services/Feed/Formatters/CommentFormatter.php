<?php

namespace App\Services\Feed\Formatters;

use App\Models\Pet;
use BeyondCode\Comments\Comment;
use Spatie\Activitylog\Models\Activity;

class CommentFormatter extends BaseActivityFormatter
{
    public function format(Activity $activity): array
    {
        $properties = $activity->properties->toArray();

        $comment = null;
        if (! empty($properties['comment_id'])) {
            $comment = Comment::find($properties['comment_id']);
        }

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
            'type' => 'comment',
            'pet_id' => $pet?->id ?? '',
            'url' => $url,
            'title' => $post?->getPostTitle() ?? '',
            'zone' => $post?->location?->friendly_area ?? '',
            'description' => $causer?->name.' dijo: '.$comment?->comment ?? $activity->description,
            'photo' => $photo,
            'status' => null,
            'timestamp' => $activity->created_at->toISOString(),
            'timestamp_human' => $activity->created_at->diffForHumans(),
        ];
    }
}
