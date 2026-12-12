<?php

namespace App\Events;

use App\Contracts\TerminatesPetPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a pet is reported deceased and its post is flipped to DECEASED.
 */
class PetDeceased implements TerminatesPetPost
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public Pet $pet,
        public LostPet|FoundPet|SeenPet $post,
    ) {}

    public function terminatedPosts(): array
    {
        return [$this->post];
    }

    public function isSensitiveTermination(): bool
    {
        return true;
    }
}
