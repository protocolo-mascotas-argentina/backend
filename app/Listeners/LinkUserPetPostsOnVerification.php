<?php

namespace App\Listeners;

use App\Actions\LinkUserPetPosts;
use App\Mail\PostsLinkedToAccountEmail;
use App\Services\Mail\OutboundMail;
use Illuminate\Auth\Events\Verified;

class LinkUserPetPostsOnVerification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Verified $event): void
    {
        $user = $event->user;

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        if ($linkedPosts->isNotEmpty()) {
            OutboundMail::send(new PostsLinkedToAccountEmail($user, $linkedPosts));
        }
    }
}
