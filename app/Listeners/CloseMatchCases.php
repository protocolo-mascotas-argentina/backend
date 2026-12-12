<?php

namespace App\Listeners;

use App\Contracts\TerminatesPetPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\SeenPet;
use App\Services\MatchCase\MatchCaseFlow;
use App\Utils\Enums\MatchCaseState;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A post that reached a terminal state cannot be part of an open coincidence
 * any more. The case itself is kept — it is the history of what happened — but
 * it stops asking the families for an answer.
 */
class CloseMatchCases implements ShouldQueue
{
    public function __construct(private readonly MatchCaseFlow $flow) {}

    public function handle(TerminatesPetPost $event): void
    {
        foreach ($event->terminatedPosts() as $post) {
            $this->closeForPost($post);
        }
    }

    private function closeForPost(LostPet|FoundPet|SeenPet $post): void
    {
        if ($post instanceof SeenPet) {
            return;
        }

        $column = $post instanceof LostPet ? 'lost_pet_id' : 'found_pet_id';

        MatchCase::query()
            ->where($column, $post->id)
            ->whereIn('state', array_column(MatchCaseState::openCases(), 'value'))
            ->get()
            ->each(fn (MatchCase $matchCase) => $this->flow->closeForTerminatedPost($matchCase));
    }
}
