<?php

namespace App\View\Components\Inbox;

use App\Contracts\PetPost;
use App\Models\Conversation;
use App\Models\Pet;
use App\Services\Inbox\Inbox;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;

/**
 * The "write to the family" entry on a pet page. It adapts to the viewer:
 * guests are sent to log in, the owner to their threads, and anyone who
 * already wrote back into their own conversation.
 */
class PostCta extends Component
{
    public string $state;

    public ?Conversation $existing = null;

    public ?string $blocker = null;

    public int $threadCount = 0;

    public function __construct(Inbox $inbox, public Pet $pet, public PetPost&Model $post)
    {
        $user = auth()->user();

        if ($user === null) {
            $this->state = 'guest';

            return;
        }

        if ($post->getAttribute('user_id') === $user->id) {
            $this->state = 'owner';
            $this->threadCount = Conversation::query()->whereMorphedTo('subject', $post)->whereHas('messages')->count();

            return;
        }

        $this->existing = $inbox->existingThreadAbout($user, $post);

        if ($this->existing instanceof Conversation) {
            $this->state = 'existing';

            return;
        }

        $this->blocker = $inbox->startBlocker($user, $post);
        $this->state = $this->blocker === null ? 'start' : 'blocked';
    }

    public function render(): View|Closure|string
    {
        return view('components.inbox.post-cta');
    }
}
