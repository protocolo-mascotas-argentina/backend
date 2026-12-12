<?php

namespace App\Http\Controllers;

use App\Contracts\PetPost;
use App\Enums\ConversationKind;
use App\Http\Requests\SendInboxMessageRequest;
use App\Models\Conversation;
use App\Models\Pet;
use App\Models\User;
use App\Services\Inbox\Inbox;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Opening a thread: about a pet post (from the contact card) or with the team.
 * A member who already has a thread is sent straight into it.
 */
class StartConversationController extends Controller
{
    public const NEW_THREADS_PER_DAY = 5;

    public function __construct(private readonly Inbox $inbox) {}

    public function create(Request $request, Pet $pet): View|RedirectResponse
    {
        $user = $request->user();
        $post = $this->postOf($pet);

        $existing = $this->inbox->existingThreadAbout($user, $post);

        if ($existing instanceof Conversation) {
            return redirect()->route('inbox.show', $existing);
        }

        return view('inbox.compose', [
            'pet' => $pet,
            'post' => $post,
            'blocker' => $this->inbox->startBlocker($user, $post),
            'ownerHasAccount' => $post->getRelationValue('user') instanceof User,
        ]);
    }

    public function store(SendInboxMessageRequest $request, Pet $pet): RedirectResponse
    {
        $user = $request->user();
        $post = $this->postOf($pet);
        $body = $request->validated('body');

        $existing = $this->inbox->existingThreadAbout($user, $post);

        if ($existing instanceof Conversation) {
            $blocker = $this->inbox->replyBlocker($existing, $user);

            if ($blocker === null) {
                $this->inbox->send($existing, $user, $body);
            }

            return redirect()->route('inbox.show', $existing)->with($blocker === null ? 'success' : 'error', $blocker ?? 'Mensaje enviado.');
        }

        $blocker = $this->inbox->startBlocker($user, $post);

        if ($blocker !== null) {
            return redirect()->route('inbox.compose', $pet)->with('error', $blocker);
        }

        $limiterKey = 'inbox-new-thread:'.$user->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::NEW_THREADS_PER_DAY)) {
            return redirect()->route('inbox.compose', $pet)
                ->withInput()
                ->with('error', 'Llegaste al límite de conversaciones nuevas por hoy. Podés seguir respondiendo las que ya tenés.');
        }

        RateLimiter::hit($limiterKey, 60 * 60 * 24);

        $conversation = $this->inbox->startAbout($user, $post, $body);

        return redirect()->route('inbox.show', $conversation)->with('success', 'Mensaje enviado. Te avisamos cuando te respondan.');
    }

    public function createForTeam(Request $request): View|RedirectResponse
    {
        $existing = Conversation::query()
            ->where('kind', ConversationKind::Staff)
            ->where('starter_id', $request->user()->id)
            ->first();

        if ($existing instanceof Conversation) {
            return redirect()->route('inbox.show', $existing);
        }

        return view('inbox.compose', [
            'pet' => null,
            'post' => null,
            'blocker' => null,
            'ownerHasAccount' => true,
        ]);
    }

    public function storeForTeam(SendInboxMessageRequest $request): RedirectResponse
    {
        $conversation = $this->inbox->teamThreadFor($request->user());

        $this->inbox->send($conversation, $request->user(), $request->validated('body'));

        return redirect()->route('inbox.show', $conversation)->with('success', 'Mensaje enviado al equipo.');
    }

    private function postOf(Pet $pet): PetPost&Model
    {
        $post = $pet->getPostModel();

        abort_unless($post instanceof PetPost, 404);

        return $post;
    }
}
