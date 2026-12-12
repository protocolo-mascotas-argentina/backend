<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendInboxMessageRequest;
use App\Models\Conversation;
use App\Services\Inbox\Inbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ConversationMessagesController extends Controller
{
    public function __construct(private readonly Inbox $inbox) {}

    public function store(SendInboxMessageRequest $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $this->authorize('view', $conversation);

        $blocker = $this->inbox->replyBlocker($conversation, $user);

        if ($blocker !== null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker], 403);
            }

            return redirect()->route('inbox.show', $conversation)->with('error', $blocker);
        }

        $message = $this->inbox->send($conversation, $user, $request->validated('body'));

        if ($request->expectsJson()) {
            $message->load('user');

            return response()->json([
                'html' => view('inbox._messages', ['messages' => collect([$message]), 'viewer' => $user, 'conversation' => $conversation])->render(),
                'last_id' => $message->id,
            ]);
        }

        return redirect()->to(route('inbox.show', $conversation).'#ultimo');
    }
}
