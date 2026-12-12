<?php

namespace App\View\Components\Pet\V2;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Models\SeenPet;
use App\Services\Checkin\CheckinQuestionnaire;
use App\Services\Posts\ResolvePostRecipient;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

/**
 * Moderator widget on the pet profile: mail the person behind the case to ask
 * whether they are still there — the family still searching, the transit still
 * holding the pet — and show what came back the last few times we asked.
 */
class CheckinTools extends Component
{
    public LostPet|FoundPet|SeenPet|null $post;

    public ?string $recipientEmail;

    public ?string $question;

    /**
     * @var Collection<int, PostCheckin>
     */
    public Collection $checkins;

    public ?PostCheckin $lastCheckin;

    public function __construct(
        public Pet $pet,
        ResolvePostRecipient $resolver,
        CheckinQuestionnaire $questionnaire,
    ) {
        $this->post = $pet->getCasePost();
        $this->recipientEmail = $resolver->handle($this->post)['email'] ?? null;
        $this->question = $this->post === null ? null : $questionnaire->question($this->post);

        $this->checkins = $this->post === null
            ? new Collection
            : PostCheckin::query()
                ->where('post_type', $this->post->getMorphClass())
                ->where('post_id', $this->post->getKey())
                ->with('sentBy')
                ->latest('id')
                ->limit(5)
                ->get();

        $this->lastCheckin = $this->checkins->first();
    }

    /**
     * Whether we are still waiting on an answer, which is what makes the resend
     * a "force" rather than a first ask.
     */
    public function isAwaitingAnswer(): bool
    {
        return $this->lastCheckin !== null && $this->lastCheckin->isPending();
    }

    public function canSend(): bool
    {
        return $this->post !== null && $this->recipientEmail !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.checkin-tools');
    }
}
