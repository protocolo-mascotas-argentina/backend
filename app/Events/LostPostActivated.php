<?php

namespace App\Events;

use App\Models\LostPet;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a lost pet post becomes active, right after it is published.
 * Listeners may onboard the owner with the next steps to maximise the chances
 * of a reunion.
 *
 * Listeners must tolerate being fired more than once for the same post.
 */
class LostPostActivated
{
    use Dispatchable, SerializesModels;

    /**
     * @param  string  $source  how the post got activated: free or admin
     */
    public function __construct(public LostPet $post, public string $source = 'free') {}
}
