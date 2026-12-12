<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Services\Inbox\InboxPresenter;
use App\Utils\Enums\PostStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MyInboxController extends Controller
{
    public function __construct(
        private readonly Inbox $inbox,
        private readonly InboxPresenter $presenter,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $archived = $request->boolean('archivadas');

        $this->inbox->claimOwnedPostThreads($user);
        $this->recordHeartbeatOnOpenPosts($user);

        activity()
            ->causedBy($user)
            ->withProperties([
                'type' => 'info',
            ])
            ->log('revisó la casilla de mensajes');

        return view('inbox.index', [
            'threads' => $this->presenter->threadsFor($user, $archived),
            'showingArchived' => $archived,
            'active' => null,
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();

        $this->authorize('view', $conversation);

        $this->inbox->markRead($conversation, $user);

        $conversation->load(['participants', 'subject.petable', 'subject.user', 'starter', 'latestMessage']);
        $messages = $conversation->messages()->with('user')->get();
        $counterpart = $conversation->counterpartOf($user);

        return view('inbox.show', [
            'threads' => $this->presenter->threadsFor($user, $conversation->participantFor($user)?->archived_at !== null),
            'showingArchived' => $conversation->participantFor($user)?->archived_at !== null,
            'active' => $this->presenter->forMember($conversation, $user),
            'conversation' => $conversation,
            'messages' => $messages,
            'replyBlocker' => $this->inbox->replyBlocker($conversation, $user),
            'counterpart' => $counterpart,
            'hasBlockedCounterpart' => $counterpart instanceof User && $this->inbox->hasBlocked($user, $counterpart),
            'lastMessageId' => (int) $messages->max('id'),
        ]);
    }

    /**
     * Lines newer than the one the open thread already shows, pre-rendered.
     */
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        $this->authorize('view', $conversation);

        $messages = $conversation->messages()
            ->with('user')
            ->where('id', '>', $request->integer('after'))
            ->get();

        if ($messages->isNotEmpty()) {
            $this->inbox->markRead($conversation, $user);
        }

        return response()->json([
            'html' => view('inbox._messages', ['messages' => $messages, 'viewer' => $user, 'conversation' => $conversation])->render(),
            'last_id' => $messages->max('id') ?? $request->integer('after'),
        ]);
    }

    public function archive(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('view', $conversation);

        $this->inbox->setArchived($conversation, $request->user(), true);

        return redirect()->route('inbox.index')->with('success', 'Archivamos la conversación. Vuelve a la bandeja si llega un mensaje nuevo.');
    }

    public function unarchive(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('view', $conversation);

        $this->inbox->setArchived($conversation, $request->user(), false);

        return redirect()->route('inbox.show', $conversation)->with('success', 'La conversación volvió a tu bandeja.');
    }

    /**
     * Checking the inbox proves the owner is still following their open cases,
     * so it counts as a heartbeat on each of them.
     */
    private function recordHeartbeatOnOpenPosts(User $user): void
    {
        $openStatuses = [
            PostStatus::ACTIVE->value,
            PostStatus::EXPIRED->value,
            PostStatus::UNREACHABLE->value,
        ];

        $user->lostPets()->whereIn('status', $openStatuses)->update(['last_heartbeat_at' => now()]);
        $user->foundPets()->whereIn('status', $openStatuses)->update(['last_heartbeat_at' => now()]);
    }
}
