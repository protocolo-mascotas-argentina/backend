<?php

namespace App\Listeners;

use App\Contracts\TerminatesPetPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;

/**
 * Removes open comparisons and sightings tied to a post that reached a terminal
 * state, so resolved pets stop surfacing as active matches without waiting for
 * the scheduled cleanup job.
 */
class CloseComparisons implements ShouldQueue
{
    public function handle(TerminatesPetPost $event): void
    {
        $sensitive = $event->isSensitiveTermination();

        foreach ($event->terminatedPosts() as $post) {
            $this->closeForPost($post, $sensitive);
        }
    }

    private function closeForPost(LostPet|FoundPet|SeenPet $post, bool $sensitive): void
    {
        if ($post instanceof LostPet) {
            $this->deleteComparisons(PetComparison::where('lost_pet_id', $post->id)->get(), $sensitive);
            $this->deleteSightseeings(PetSightseeing::where('lost_pet_id', $post->id)->get(), $sensitive);

            return;
        }

        if ($post instanceof FoundPet) {
            $this->deleteComparisons(PetComparison::where('found_pet_id', $post->id)->get(), $sensitive);

            return;
        }

        $this->deleteSightseeings(PetSightseeing::where('seen_pet_id', $post->id)->get(), $sensitive);
    }

    /**
     * @param  Collection<int, PetComparison>  $comparisons
     */
    private function deleteComparisons($comparisons, bool $sensitive): void
    {
        foreach ($comparisons as $comparison) {
            logger()->info("Closing comparison COMP_ID={$comparison->id} after terminal post state");

            activity()
                ->withProperties([
                    'type' => 'info',
                    'sensitive' => $sensitive,
                    'comparison_id' => $comparison->id,
                ])
                ->log('cerró comparación por estado terminal de la publicación');

            $comparison->deleteQuietly();
        }
    }

    /**
     * @param  Collection<int, PetSightseeing>  $sightseeings
     */
    private function deleteSightseeings($sightseeings, bool $sensitive): void
    {
        foreach ($sightseeings as $sightseeing) {
            logger()->info("Closing sightseeing SIGHT_ID={$sightseeing->id} after terminal post state");

            activity()
                ->withProperties([
                    'type' => 'info',
                    'sensitive' => $sensitive,
                    'sightseeing_id' => $sightseeing->id,
                ])
                ->log('cerró avistaje por estado terminal de la publicación');

            $sightseeing->deleteQuietly();
        }
    }
}
