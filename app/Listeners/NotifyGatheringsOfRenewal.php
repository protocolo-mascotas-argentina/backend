<?php

namespace App\Listeners;

use App\Events\PostRenewed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Services\Gatherings\GatheringCaseNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tells the gatherings helping with a case that its post was renewed. Quiet
 * renewals (a velita's, or one released after e-mail confirmation) stay quiet
 * here too.
 */
class NotifyGatheringsOfRenewal implements ShouldQueue
{
    public function __construct(private readonly GatheringCaseNotifier $gatherings) {}

    public function handle(PostRenewed $event): void
    {
        if ($event->quiet) {
            return;
        }

        $except = $event->user !== null ? [$event->user->id] : [];

        foreach ($event->posts as $post) {
            if (! ($post instanceof LostPet || $post instanceof FoundPet)) {
                continue;
            }

            $name = GatheringCaseNotifier::petName($post);

            $this->gatherings->notify($post, "Se renovó la publicación de {$name}", 'La familia sigue buscando: la publicación vuelve a estar activa.', $except);
        }
    }
}
