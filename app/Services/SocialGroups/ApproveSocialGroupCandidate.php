<?php

namespace App\Services\SocialGroups;

use App\Models\SocialGroup;
use App\Models\SocialGroupCandidate;
use App\Models\User;
use App\Utils\Enums\SocialGroupCandidateStatus;
use App\Utils\Enums\SocialGroupStatus;

/**
 * Promotes a reviewed candidate into the directory, applying the moderator's
 * corrections (name, coverage, species, rating) over what the AI proposed.
 */
class ApproveSocialGroupCandidate
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    public function handle(SocialGroupCandidate $candidate, array $overrides, User $moderator): SocialGroup
    {
        $rating = $overrides['rating'] ?? null;

        $group = SocialGroup::create([
            'name' => $overrides['name'] ?? $candidate->name,
            'platform' => $overrides['platform'] ?? $candidate->platform,
            'url' => $overrides['url'] ?? $candidate->url,
            'description' => $overrides['description'] ?? $candidate->description,
            'species' => $overrides['species'] ?? $candidate->species,
            'rating' => $rating,
            'area_label' => $overrides['area_label'] ?? $candidate->area_label,
            'center_lat' => $overrides['center_lat'] ?? $candidate->center_lat,
            'center_lng' => $overrides['center_lng'] ?? $candidate->center_lng,
            'radius_km' => $overrides['radius_km'] ?? $candidate->radius_km ?? config('biz.social_groups.default_radius_km', 25),
            'status' => SocialGroupStatus::ACTIVE,
            'notes' => $overrides['notes'] ?? null,
            'created_by' => $moderator->id,
            'rated_by' => $rating === null ? null : $moderator->id,
            'rated_at' => $rating === null ? null : now(),
        ]);

        $candidate->update([
            'status' => SocialGroupCandidateStatus::APPROVED,
            'social_group_id' => $group->id,
            'reviewed_by' => $moderator->id,
            'reviewed_at' => now(),
        ]);

        activity()
            ->performedOn($group)
            ->causedBy($moderator)
            ->log('aprobó un grupo comunitario sugerido por IA');

        return $group;
    }
}
