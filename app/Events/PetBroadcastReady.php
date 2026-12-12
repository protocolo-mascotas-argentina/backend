<?php

namespace App\Events;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a public pet post (lost/found/seen) has been fully processed and
 * is ready to be announced on the public Telegram community channel.
 */
class PetBroadcastReady
{
    use Dispatchable, SerializesModels;

    public function __construct(public LostPet|FoundPet|SeenPet $post) {}
}
