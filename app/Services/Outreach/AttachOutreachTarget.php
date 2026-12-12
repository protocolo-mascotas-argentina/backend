<?php

namespace App\Services\Outreach;

use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\SocialGroup;
use App\Models\User;
use App\Utils\Enums\OutreachTargetStatus;

/**
 * Adds a group to a plan by hand. A group removed before comes back with its
 * tracking reset, so re-adding never resurrects a stale "publicado" mark.
 */
class AttachOutreachTarget
{
    public function handle(OutreachPlan $plan, SocialGroup $group, ?User $moderator = null): OutreachTarget
    {
        $target = OutreachTarget::withTrashed()
            ->where('outreach_plan_id', $plan->id)
            ->where('social_group_id', $group->id)
            ->first();

        if ($target === null) {
            return OutreachTarget::create([
                'outreach_plan_id' => $plan->id,
                'social_group_id' => $group->id,
                'status' => OutreachTargetStatus::PENDING,
                'position' => 1 + (int) OutreachTarget::withTrashed()->where('outreach_plan_id', $plan->id)->max('position'),
                'added_by' => $moderator?->id,
            ]);
        }

        $target->restore();
        $target->update([
            'status' => OutreachTargetStatus::PENDING,
            'published_at' => null,
            'published_by' => null,
            'added_by' => $moderator?->id,
        ]);

        return $target;
    }
}
