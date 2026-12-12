<?php

namespace App\Policies;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;

/**
 * Who a person is to a lost, found or seen post. Call sites ask through the
 * gate with {@see PetPostAbility} instead of comparing `user_id` by hand, so
 * co-managers are honoured everywhere at once.
 */
class PetPostPolicy
{
    /**
     * The account holding the post.
     */
    public function own(User $user, LostPet|FoundPet|SeenPet $post): bool
    {
        return $post->user_id !== null && (int) $post->user_id === (int) $user->id;
    }

    /**
     * Anyone running the search for the post: its holder and, on lost and
     * found posts, the co-managers they invited. Sightings have no family.
     */
    public function manage(User $user, LostPet|FoundPet|SeenPet $post): bool
    {
        if ($this->own($user, $post)) {
            return true;
        }

        return ! $post instanceof SeenPet
            && ! $user->isBanned()
            && $post->isCoManagedBy($user);
    }

    /**
     * Determine if user can support a pet post.
     *
     * Rules:
     * - Must be authenticated
     * - Cannot support a post they manage
     * - Post must be active (not expired, reunited, etc.)
     */
    public function support(User $user, LostPet|FoundPet|SeenPet $supportable): bool
    {
        if ($user->can(PetPostAbility::Manage, $supportable)) {
            return false;
        }

        if (property_exists($supportable, 'status')) {
            return $supportable->status === PostStatus::ACTIVE->value;
        }

        return true;
    }
}
