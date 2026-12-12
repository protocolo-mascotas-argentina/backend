<?php

namespace App\Events;

use App\Models\FoundPet;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a found pet post has been fully processed and is live. Found posts
 * activate immediately (no payment required). Listeners may onboard the finder
 * with the next steps to help return the pet to its family.
 */
class FoundPostActivated
{
    use Dispatchable, SerializesModels;

    public function __construct(public FoundPet $post) {}
}
