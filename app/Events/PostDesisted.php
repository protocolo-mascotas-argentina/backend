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
 * Fired when an owner withdraws a search and the post is flipped to DESISTED.
 */
class PostDesisted implements TerminatesPetPost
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
        return false;
    }
}
