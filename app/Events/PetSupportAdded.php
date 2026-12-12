<?php

namespace App\Events;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a user adds "apoyo solidario" to a public pet post, so it can be
 * celebrated on the community Telegram channel as social proof.
 */
class PetSupportAdded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public LostPet|FoundPet|SeenPet $post,
        public User $supporter,
        public int $supportsCount,
        public ?string $message = null,
    ) {}
}
