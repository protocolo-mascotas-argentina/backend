<?php

namespace App\Services\Journey;

use App\Enums\PetPostAbility;
use App\Models\JourneyProgress;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Who may see and tick a journey. The family, either logged in as the post
 * owner or through the signed link mailed to them — whose token is kept in
 * session so ticking a step does not need a fresh signature — plus staff.
 */
class JourneyAccess
{
    public function canManage(?User $user): bool
    {
        return $user?->can('system') === true;
    }

    /**
     * Whether this visitor owns the case, without needing the journey to exist
     * yet. Lets a public page decide if it is worth building one at all.
     */
    public function ownsCase(Request $request, Pet $pet): bool
    {
        $user = $request->user();

        if ($this->canManage($user)) {
            return true;
        }

        $post = $pet->getCasePost();

        return $user !== null && $post !== null && $user->can(PetPostAbility::Manage, $post);
    }

    public function canTrack(Request $request, JourneyProgress $progress): bool
    {
        $user = $request->user();

        return $this->canManage($user)
            || $this->isOwner($user, $progress)
            || $this->hasGrant($request, $progress);
    }

    /**
     * Remembers a valid signed visit so the family can keep ticking steps off
     * during the session.
     */
    public function grant(Request $request, JourneyProgress $progress): void
    {
        $request->session()->put($this->sessionKey($progress), $progress->token);
    }

    public function isOwner(?User $user, JourneyProgress $progress): bool
    {
        if ($user === null) {
            return false;
        }

        $post = $progress->pet?->getCasePost();

        return $post !== null && $user->can(PetPostAbility::Manage, $post);
    }

    private function hasGrant(Request $request, JourneyProgress $progress): bool
    {
        return $request->session()->get($this->sessionKey($progress)) === $progress->token;
    }

    private function sessionKey(JourneyProgress $progress): string
    {
        return "journey.progress.{$progress->id}";
    }
}
