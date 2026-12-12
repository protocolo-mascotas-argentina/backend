<?php

namespace App\Traits;

use App\Models\PetSupport;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Trait Supportable
 *
 * Add support functionality to models (LostPet, FoundPet, SeenPet)
 */
trait Supportable
{
    /**
     * Answers already looked up on this instance, by user id: the post page
     * asks the same question from several partials.
     *
     * @var array<int, bool>
     */
    protected array $supportedByUser = [];

    /**
     * Get all supports for this model.
     */
    public function supports(): MorphMany
    {
        return $this->morphMany(PetSupport::class, 'supportable')
            ->latest();
    }

    /**
     * Forget the remembered answer for this person, after they support or
     * stop supporting the post.
     */
    public function forgetSupportedBy(User $user): void
    {
        unset($this->supportedByUser[$user->id]);
    }

    /**
     * Check if user has supported this post.
     */
    public function isSupportedBy(?User $user): bool
    {
        if (is_null($user)) {
            return false;
        }

        if ($this->relationLoaded('supports')) {
            return $this->supports->contains('user_id', $user->id);
        }

        return $this->supportedByUser[$user->id] ??= $this->supports()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Get supporters (users who supported).
     */
    public function supporters()
    {
        return $this->belongsToMany(
            User::class,
            'pet_supports',
            'supportable_id',
            'user_id'
        )
            ->where('supportable_type', $this->getMorphClass())
            ->withTimestamps()
            ->withPivot('message')
            ->latest('pet_supports.created_at');
    }

    /**
     * Get total supports count (from cached column).
     */
    public function getSupportsCount(): int
    {
        return $this->supports_count ?? 0;
    }
}
