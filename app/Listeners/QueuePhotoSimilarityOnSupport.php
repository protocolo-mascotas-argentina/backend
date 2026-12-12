<?php

namespace App\Listeners;

use App\Events\PetSupportAdded;
use App\Jobs\ScorePostPhotoSimilarityJob;
use App\Services\PhotoSimilarity\PhotoSimilarityCandidates;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * An apoyo solidario is what makes a post worth the cost of photo similarity.
 * Queued on the photo-similarity queue so nothing here can slow down or break
 * the support request itself.
 */
class QueuePhotoSimilarityOnSupport implements ShouldQueue
{
    public function __construct(private PhotoSimilarityCandidates $candidates) {}

    public function viaQueue(): string
    {
        return (string) config('biz.photo_similarity.queue', 'photo-similarity');
    }

    public function shouldQueue(PetSupportAdded $event): bool
    {
        return (bool) config('biz.photo_similarity.enabled');
    }

    public function handle(PetSupportAdded $event): void
    {
        if (! $this->candidates->isEligible($event->post)) {
            return;
        }

        ScorePostPhotoSimilarityJob::dispatch($event->post);
    }
}
