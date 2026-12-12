<?php

namespace App\View\Components\Pet\V2;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Threads opened about this post, for the family and the team. Each row links
 * into the inbox, where the conversation actually happens.
 */
class Messages extends Component
{
    public bool $canView;

    public bool $canViewSensitive;

    public bool $canModerate;

    /**
     * @param  Collection<int, Conversation>  $threads
     */
    public function __construct(
        public Collection $threads,
        public bool $isOwner = false,
    ) {
        $user = auth()->user();

        $this->canView = $isOwner
            || ($user?->can('edit pet') ?? false)
            || ($user?->can('system') ?? false);

        $this->canViewSensitive = $user?->can('system') ?? false;
        $this->canModerate = $user?->can('manage messages') ?? false;
    }

    public function urlFor(Conversation $conversation): ?string
    {
        $user = auth()->user();

        if ($user !== null && $conversation->participantFor($user) instanceof ConversationParticipant) {
            return route('inbox.show', $conversation);
        }

        if ($this->canModerate) {
            return route('admin.messages.show', $conversation);
        }

        return $this->isOwner ? route('inbox.index') : null;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.messages');
    }
}
