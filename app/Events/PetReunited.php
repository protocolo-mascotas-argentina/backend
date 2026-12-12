<?php

namespace App\Events;

use App\Contracts\TerminatesPetPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a pet has been declared reunited with its family and the related
 * lost/found/seen posts have been flipped to REUNITED. This is the platform's
 * core success moment; listeners may celebrate it, notify the community, close
 * open comparisons, or bust cached stats.
 */
class PetReunited implements TerminatesPetPost
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<int, LostPet|FoundPet|SeenPet>  $posts  Posts flipped to REUNITED.
     */
    public function __construct(
        public ReunitedPet $reunitedPet,
        public ?Pet $pet = null,
        public ?User $user = null,
        public array $posts = [],
    ) {}

    public function terminatedPosts(): array
    {
        return $this->posts;
    }

    public function isSensitiveTermination(): bool
    {
        return false;
    }
}
