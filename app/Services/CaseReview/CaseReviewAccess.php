<?php

namespace App\Services\CaseReview;

use App\Enums\PetPostAbility;
use App\Models\LostPet;
use App\Models\User;
use App\Settings\MatchingSettings;

/**
 * Who may open a lost case's "Repaso caso por caso": moderators always; the
 * family that published it once the review is opened to owners.
 */
class CaseReviewAccess
{
    public const STAFF_PERMISSION = 'manage posts';

    public function __construct(private readonly MatchingSettings $settings) {}

    public function canView(?User $user, LostPet $lostPet): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->isStaff($user) || ($this->settings->caseReviewForOwners && $this->isOwner($user, $lostPet));
    }

    public function isStaff(User $user): bool
    {
        return $user->can(self::STAFF_PERMISSION);
    }

    public function isOwner(User $user, LostPet $lostPet): bool
    {
        return $user->can(PetPostAbility::Manage, $lostPet);
    }
}
