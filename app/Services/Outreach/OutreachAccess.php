<?php

namespace App\Services\Outreach;

use App\Enums\PetPostAbility;
use App\Models\OutreachPlan;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Who may touch a plan. Moderators curate it; the family tracks it, either
 * logged in as the post owner or through the signed link mailed to them, whose
 * token is kept in session so the follow-up posts do not need a signature.
 */
class OutreachAccess
{
    public function canManage(?User $user): bool
    {
        return $user?->can('manage social groups') === true;
    }

    public function canTrack(Request $request, OutreachPlan $plan): bool
    {
        $user = $request->user();

        return $this->canManage($user)
            || $this->isOwner($user, $plan)
            || $this->hasGrant($request, $plan);
    }

    /**
     * Remembers a valid signed visit so the family can keep ticking groups off
     * during the session.
     */
    public function grant(Request $request, OutreachPlan $plan): void
    {
        $request->session()->put($this->sessionKey($plan), $plan->token);
    }

    public function isOwner(?User $user, OutreachPlan $plan): bool
    {
        if ($user === null) {
            return false;
        }

        $post = $plan->pet?->getCasePost();

        return $post !== null && $user->can(PetPostAbility::Manage, $post);
    }

    private function hasGrant(Request $request, OutreachPlan $plan): bool
    {
        return $request->session()->get($this->sessionKey($plan)) === $plan->token;
    }

    private function sessionKey(OutreachPlan $plan): string
    {
        return "outreach.plan.{$plan->id}";
    }
}
