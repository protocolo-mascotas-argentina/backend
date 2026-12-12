<?php

namespace App\Listeners;

use App\Events\PostCheckinAnswered;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Velitas\Velitas;
use App\Utils\Enums\PostCheckinAnswer;

/**
 * Answering "sigo buscando" to a check-in lights a velita for the person the
 * check-in was sent to, so the two ways of saying it never disagree. Does
 * nothing when that person may not light one right now.
 */
class LightVelitaOnCheckin
{
    public function __construct(private Velitas $velitas) {}

    public function handle(PostCheckinAnswered $event): void
    {
        if ($event->answer !== PostCheckinAnswer::StillOpen) {
            return;
        }

        $post = $event->checkin->post;
        $user = $event->checkin->user;

        if (! ($post instanceof LostPet || $post instanceof FoundPet) || ! $user instanceof User) {
            return;
        }

        $this->velitas->light($user, $post);
    }
}
