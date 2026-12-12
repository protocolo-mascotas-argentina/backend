<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\OutreachPlan;
use App\Utils\Enums\OutreachTargetStatus;

/**
 * "Publicá en los grupos de tu zona". The outreach plan is curated separately;
 * this step just points at it and considers itself done once the family ticked
 * off at least one group there, so the two lists never contradict each other.
 */
class OutreachGroupsStep implements JourneyStepHandler
{
    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        if ($progress->pet === null || $this->plan($progress) === null) {
            return null;
        }

        return route('pet.outreach.show', $progress->pet);
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        $plan = $this->plan($progress);

        if ($plan === null) {
            return false;
        }

        return $plan->targets()
            ->where('status', OutreachTargetStatus::PUBLISHED->value)
            ->exists();
    }

    private function plan(JourneyProgress $progress): ?OutreachPlan
    {
        return OutreachPlan::where('pet_id', $progress->pet_id)->first();
    }
}
