<?php

namespace App\Traits;

use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Models\User;
use App\Services\Family\PostFamily;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/**
 * A lost or found post can be run by its holder plus the co-managers they
 * invited. Membership rules live in {@see PostFamily}; this trait only exposes
 * the relations and the "posts this person runs" query.
 */
trait HasCoManagers
{
    /**
     * @return MorphMany<PetPostMember, $this>
     */
    public function coManagers(): MorphMany
    {
        return $this->morphMany(PetPostMember::class, 'post');
    }

    /**
     * @return MorphMany<PetPostInvitation, $this>
     */
    public function familyInvitations(): MorphMany
    {
        return $this->morphMany(PetPostInvitation::class, 'post');
    }

    /**
     * Posts the person holds or co-manages.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $posts): Builder => $posts
            ->where($this->qualifyColumn('user_id'), $user->id)
            ->orWhereHas('coManagers', fn (Builder $members): Builder => $members->where('user_id', $user->id)));
    }

    public function isCoManagedBy(User $user): bool
    {
        return $this->coManagers->contains('user_id', $user->id);
    }

    /**
     * The holder followed by every co-manager, oldest first.
     *
     * @return Collection<int, User>
     */
    public function managers(): Collection
    {
        $this->loadMissing('user', 'coManagers.user');

        return collect([$this->user])
            ->concat($this->coManagers->sortBy('joined_at')->map(fn (PetPostMember $member): User => $member->user))
            ->filter(fn (?User $user): bool => $user instanceof User)
            ->unique('id')
            ->values();
    }
}
