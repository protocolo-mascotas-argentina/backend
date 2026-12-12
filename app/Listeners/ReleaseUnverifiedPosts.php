<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\QuickPost\UnverifiedPosts;
use Illuminate\Auth\Events\Verified;

/**
 * Confirming the e-mail shows again the quick posts hidden while waiting for
 * it and sends what was held back.
 */
class ReleaseUnverifiedPosts
{
    public function __construct(private UnverifiedPosts $unverifiedPosts) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->unverifiedPosts->release($event->user);
        }
    }
}
