<?php

namespace App\Services\Outreach;

use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\Pet;
use App\Models\SocialGroup;
use App\Models\User;
use App\Services\SocialGroups\FindGroupsForPost;
use App\Utils\Enums\OutreachTargetStatus;
use Illuminate\Support\Collection;

/**
 * Creates the outreach plan of a case and fills it with the groups the directory
 * suggests for its area and species. Running it again only adds what is missing:
 * groups a moderator removed stay removed, and the family's ticks are untouched.
 */
class BuildOutreachPlan
{
    public function __construct(private FindGroupsForPost $finder) {}

    public function handle(Pet $pet, ?User $moderator = null): OutreachPlan
    {
        $plan = OutreachPlan::firstOrCreate(
            ['pet_id' => $pet->id],
            ['created_by' => $moderator?->id],
        );

        $this->addSuggestions($plan, $pet);

        return $plan->load(['targets.socialGroup']);
    }

    /**
     * @return Collection<int, SocialGroup>
     */
    private function suggestions(Pet $pet): Collection
    {
        $post = $pet->getCasePost();

        if ($post === null) {
            return collect();
        }

        return $this->finder->handle($post, (int) config('biz.social_groups.outreach_limit', 20));
    }

    private function addSuggestions(OutreachPlan $plan, Pet $pet): void
    {
        $known = OutreachTarget::withTrashed()
            ->where('outreach_plan_id', $plan->id)
            ->pluck('social_group_id')
            ->all();

        $position = (int) OutreachTarget::withTrashed()
            ->where('outreach_plan_id', $plan->id)
            ->max('position');

        foreach ($this->suggestions($pet) as $group) {
            if (in_array($group->id, $known, true)) {
                continue;
            }

            OutreachTarget::create([
                'outreach_plan_id' => $plan->id,
                'social_group_id' => $group->id,
                'status' => OutreachTargetStatus::PENDING,
                'position' => ++$position,
            ]);
        }
    }
}
