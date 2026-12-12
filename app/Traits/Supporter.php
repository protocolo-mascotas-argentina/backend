<?php

namespace App\Traits;

use App\Models\PetSupport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Trait Supporter
 *
 * Add supporter functionality to User model
 */
trait Supporter
{
    /**
     * Get all supports by this user.
     */
    public function petSupports(): HasMany
    {
        return $this->hasMany(PetSupport::class);
    }

    /**
     * Support a post (create or update).
     */
    public function support(Model $supportable, ?string $message = null): PetSupport
    {
        $this->forgetSupportAnswer($supportable);

        return $this->petSupports()->updateOrCreate(
            [
                'supportable_id' => $supportable->getKey(),
                'supportable_type' => $supportable->getMorphClass(),
            ],
            [
                'message' => $message,
            ]
        );
    }

    /**
     * Remove support from a post.
     */
    public function unsupport(Model $supportable): bool
    {
        $this->forgetSupportAnswer($supportable);

        return $this->petSupports()
            ->where('supportable_id', $supportable->getKey())
            ->where('supportable_type', $supportable->getMorphClass())
            ->delete() > 0;
    }

    /**
     * Toggle support (add if not exists, remove if exists).
     */
    public function toggleSupport(Model $supportable, ?string $message = null): bool
    {
        $existing = $this->petSupports()
            ->where('supportable_id', $supportable->getKey())
            ->where('supportable_type', $supportable->getMorphClass())
            ->first();

        if ($existing) {
            $existing->delete();
            $this->forgetSupportAnswer($supportable);

            return false; // unsupported
        }

        $this->support($supportable, $message);

        return true; // supported
    }

    /**
     * Check if user has supported a post.
     */
    public function hasSupported(Model $supportable): bool
    {
        return $this->petSupports()
            ->where('supportable_id', $supportable->getKey())
            ->where('supportable_type', $supportable->getMorphClass())
            ->exists();
    }

    /**
     * Drop the post's remembered isSupportedBy() answer for this person.
     */
    private function forgetSupportAnswer(Model $supportable): void
    {
        if (method_exists($supportable, 'forgetSupportedBy')) {
            $supportable->forgetSupportedBy($this);
        }
    }
}
