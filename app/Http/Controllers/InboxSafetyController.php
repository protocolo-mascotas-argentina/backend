<?php

namespace App\Http\Controllers;

use App\Events\MessageReported;
use App\Http\Requests\ReportMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Services\Inbox\Inbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Blocking the other side of a thread and reporting a message to the team.
 */
class InboxSafetyController extends Controller
{
    public function __construct(private readonly Inbox $inbox) {}

    public function block(Request $request, Conversation $conversation): RedirectResponse
    {
        $counterpart = $this->counterpart($request, $conversation);

        $this->inbox->block($request->user(), $counterpart);

        return redirect()->route('inbox.show', $conversation)
            ->with('success', 'Bloqueaste a '.$counterpart->name.'. No va a poder escribirte y no le avisamos.');
    }

    public function unblock(Request $request, Conversation $conversation): RedirectResponse
    {
        $counterpart = $this->counterpart($request, $conversation);

        $this->inbox->unblock($request->user(), $counterpart);

        return redirect()->route('inbox.show', $conversation)->with('success', 'Desbloqueaste a '.$counterpart->name.'.');
    }

    public function report(ReportMessageRequest $request, Message $message): RedirectResponse
    {
        $report = $this->inbox->report($message, $request->user(), $request->validated('reason'));

        if ($report instanceof MessageReport) {
            event(new MessageReported($report));
        }

        return redirect()->route('inbox.show', $message->conversation_id)
            ->with('success', 'Gracias. El equipo va a revisar el mensaje.');
    }

    private function counterpart(Request $request, Conversation $conversation): User
    {
        $this->authorize('view', $conversation);

        $counterpart = $conversation->counterpartOf($request->user());

        abort_unless($counterpart instanceof User, 404);

        return $counterpart;
    }
}
