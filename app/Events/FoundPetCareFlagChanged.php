<?php

namespace App\Events;

use App\Models\FoundPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\FoundPetCareFlag;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Someone holding a pet in tránsito raised or lowered a care need on the post.
 * The post itself keeps running: this only says what the holder needs now.
 */
class FoundPetCareFlagChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public Pet $pet,
        public FoundPet $post,
        public FoundPetCareFlag $flag,
        public bool $raised,
        public ?string $reason = null,
    ) {}
}
