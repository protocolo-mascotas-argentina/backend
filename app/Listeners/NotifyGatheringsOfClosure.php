<?php

namespace App\Listeners;

use App\Contracts\TerminatesPetPost;
use App\Events\PetAdopted;
use App\Events\PetDeceased;
use App\Events\PetReunited;
use App\Events\PostDesisted;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Services\Gatherings\GatheringCaseNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tells the gatherings helping with a case that it closed, so they stop
 * spreading it. A deceased pet is announced without the word.
 */
class NotifyGatheringsOfClosure implements ShouldQueue
{
    public function __construct(private readonly GatheringCaseNotifier $gatherings) {}

    public function handle(TerminatesPetPost $event): void
    {
        $actor = property_exists($event, 'user') ? $event->user : null;
        $except = $actor !== null ? [$actor->id] : [];

        foreach ($event->terminatedPosts() as $post) {
            if (! ($post instanceof LostPet || $post instanceof FoundPet)) {
                continue;
            }

            $name = GatheringCaseNotifier::petName($post);

            [$title, $body] = match (true) {
                $event instanceof PetReunited => ["¡{$name} volvió a casa!", 'El caso se cerró como reencuentro. Gracias por ayudar a difundirlo.'],
                $event instanceof PetAdopted => ["{$name} quedó en adopción", 'El caso se cerró. Ya no hace falta difundirlo.'],
                $event instanceof PetDeceased => ["Se cerró el caso de {$name}", 'La familia cerró la publicación. Ya no hace falta difundirla.'],
                $event instanceof PostDesisted => ["Se cerró el caso de {$name}", 'La familia dejó de buscar y cerró la publicación. Ya no hace falta difundirla.'],
                default => ["Se cerró el caso de {$name}", 'Ya no hace falta difundirlo.'],
            };

            $this->gatherings->notify($post, $title, $body, $except);
        }
    }
}
