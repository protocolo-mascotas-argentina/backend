<?php

namespace App\Services\Posts;

use App\Models\LostPet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * How many lost pet posts an account may publish. Every lost post is published
 * for free, so the allowance is what keeps the same pet from being posted
 * twice: one case per account for life. A family that genuinely needs a second
 * one asks support, and an admin widens their allowance.
 */
class FreeLostPostPolicy
{
    public const DENIED_GUEST = 'guest';

    public const DENIED_EXHAUSTED = 'exhausted';

    public const EXHAUSTED_MESSAGE = 'Ya publicaste un caso con tu cuenta. Para publicar otro, escribinos por WhatsApp y lo habilitamos.';

    /**
     * How many free lost pet posts this account may ever publish.
     */
    public function allowance(User $user): int
    {
        return (int) ($user->free_lost_post_allowance ?? 1);
    }

    /**
     * Free posts already published by this account, including ones it handed
     * over to a co-manager: passing the post on does not free the slot.
     */
    public function used(User $user, ?LostPet $except = null): int
    {
        return LostPet::query()
            ->where(fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->orWhereHas('coManagers', fn (Builder $members) => $members
                    ->withTrashed()
                    ->where('user_id', $user->id)
                    ->whereNotNull('was_holder_at')))
            ->when($except?->exists, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->count();
    }

    public function remaining(User $user, ?LostPet $except = null): int
    {
        return max(0, $this->allowance($user) - $this->used($user, $except));
    }

    /**
     * The post being reactivated never counts against its own owner: it is the
     * same case, not a second one.
     */
    public function allows(?User $user, ?LostPet $except = null): bool
    {
        return $this->deniedReason($user, $except) === null;
    }

    /**
     * Why the free option is off the table, or null when it is available.
     */
    public function deniedReason(?User $user, ?LostPet $except = null): ?string
    {
        if ($user === null) {
            return self::DENIED_GUEST;
        }

        return $this->remaining($user, $except) > 0 ? null : self::DENIED_EXHAUSTED;
    }
}
