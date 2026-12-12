<?php

namespace App\Actions;

use App\Models\MatchingShowcase;
use App\Services\MatchingShowcase\ShowcaseBuilder;
use App\Services\MatchingShowcase\ShowcaseNotBuildable;
use App\Services\MatchingShowcase\ShowcaseResult;

/**
 * (Re)builds the frozen snapshot of a showcase and stores it with everything it
 * references. A rebuild clears a stale flag; a published showcase whose new
 * snapshot no longer passes the publish rule is taken off the page.
 */
class BuildMatchingShowcase
{
    public function __construct(private readonly ShowcaseBuilder $builder) {}

    public function execute(MatchingShowcase $showcase, bool $spend = true): ?ShowcaseResult
    {
        $showcase->loadMissing('lostPet');

        try {
            $result = $this->builder->build($showcase->lostPet, $spend);
        } catch (ShowcaseNotBuildable $e) {
            $showcase->update(['build_error' => $e->getMessage(), 'built_at' => now()]);

            return null;
        }

        $showcase->update([
            'snapshot' => $result->snapshot,
            'warnings' => $result->warnings,
            'media_ids' => $result->mediaIds,
            'post_refs' => $result->postRefs,
            'built_at' => now(),
            'build_error' => null,
            'stale_at' => null,
            'stale_reason' => null,
            'published_at' => $result->isPublishable() ? $showcase->published_at : null,
        ]);

        logger()->info("Matching showcase built: SHOWCASE_ID='{$showcase->id}' LOST_PET_ID='{$showcase->lost_pet_id}' PHOTO_PAIRS='{$result->photoPairsScored}' PUBLISHABLE='".($result->isPublishable() ? 'yes' : 'no')."'");

        return $result;
    }
}
