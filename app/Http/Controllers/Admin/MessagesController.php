<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConversationKind;
use App\Enums\ReputationSignal;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendInboxMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Services\Inbox\InboxPresenter;
use App\Services\Reputation\ReputationLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The team's side of the inbox: its own threads with members, plus read-only
 * (and logged) access to any member-to-member thread for moderation.
 */
class MessagesController extends Controller
{
    /**
     * List filters mapped to their human readable label.
     *
     * @var array<string, string>
     */
    private const FILTERS = [
        'pending' => 'Equipo: sin responder',
        'team' => 'Equipo: todas',
        'reported' => 'Reportados',
        'flagged' => 'Sospechosos',
        'unaddressed' => 'Sin destinatario',
        'legacy' => 'Anteriores',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [25, 50, 100];

    private const DEFAULT_PER_PAGE = 50;

    public function __construct(
        private readonly Inbox $inbox,
        private readonly InboxPresenter $presenter,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('manage messages');

        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $filter = $this->resolveFilter($request);
        $perPage = $this->resolvePerPage($request);

        $query = Conversation::query()
            ->whereHas('messages')
            ->with(['participants', 'latestMessage.user', 'subject.petable', 'subject.user', 'starter'])
            ->withCount(['messages as open_reports_count' => fn (Builder $q) => $q->whereHas('reports', fn (Builder $r) => $r->whereNull('resolved_at'))])
            ->orderByDesc('last_message_at');

        $this->applyFilter($query, $filter);

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('messages', function (Builder $m) use ($search) {
                    $m->where('body', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('instagram', 'like', "%{$search}%");
                })->orWhereHas('starter', function (Builder $u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                });
            });
        }

        $conversations = $query->paginate($perPage)->withQueryString();

        return view('admin.messages.index', [
            'conversations' => $conversations,
            'rows' => $conversations->getCollection()->map(fn (Conversation $c) => $this->presenter->forStaff($c)),
            'search' => $search,
            'filter' => $filter,
            'availableFilters' => self::FILTERS,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorize('manage messages');

        $conversation->load(['participants.user', 'subject.petable', 'subject.user', 'starter', 'latestMessage']);

        if (! $conversation->isStaffThread()) {
            activity()
                ->causedBy($request->user())
                ->performedOn($conversation)
                ->withProperties(['type' => 'info'])
                ->log('leyó una conversación privada entre miembros');
        }

        if ($conversation->isStaffThread()) {
            $this->inbox->markReadByStaff($conversation);
        }

        return view('admin.messages.show', [
            'conversation' => $conversation,
            'summary' => $this->presenter->forStaff($conversation),
            'messages' => $conversation->messages()->with(['user', 'reports.reporter'])->get(),
            'replyBlocker' => $this->inbox->replyBlocker($conversation, $request->user(), asStaff: true),
            'owner' => $conversation->postOwner(),
        ]);
    }

    public function reply(SendInboxMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('manage messages');

        $blocker = $this->inbox->replyBlocker($conversation, $request->user(), asStaff: true);

        if ($blocker !== null) {
            return redirect()->route('admin.messages.show', $conversation)->with('error', $blocker);
        }

        $this->inbox->send($conversation, $request->user(), $request->validated('body'), asStaff: true);

        return redirect()->route('admin.messages.show', $conversation)->with('success', 'Respuesta enviada como Equipo Misión Mascota.');
    }

    /**
     * Opens (or reuses) the team thread with a member so a moderator can write first.
     */
    public function startWithUser(User $user): RedirectResponse
    {
        $this->authorize('manage messages');

        return redirect()->route('admin.messages.show', $this->inbox->teamThreadFor($user));
    }

    public function markAsRead(Conversation $conversation): RedirectResponse
    {
        $this->authorize('manage messages');

        $this->inbox->markReadByStaff($conversation);

        return redirect()->back()->with('success', 'Conversación marcada como leída.');
    }

    public function markAsUnread(Conversation $conversation): RedirectResponse
    {
        $this->authorize('manage messages');

        $this->inbox->markUnreadByStaff($conversation);

        return redirect()->route('admin.messages.index')->with('success', 'Conversación marcada como no leída.');
    }

    public function resolveReport(Request $request, MessageReport $report, ReputationLedger $ledger): RedirectResponse
    {
        $this->authorize('manage messages');

        $report->update(['resolved_at' => now(), 'resolved_by' => $request->user()->id]);

        $author = $report->message?->user;

        if ($request->boolean('uphold') && $author instanceof User && ! $report->message->sent_as_staff) {
            $ledger->record($author, ReputationSignal::MessageReportUpheld, $request->user(), 'Reporte de mensaje confirmado por el equipo.', source: $report);

            return redirect()->back()->with('success', 'Reporte confirmado: se descontó reputación a quien escribió el mensaje.');
        }

        return redirect()->back()->with('success', 'Reporte marcado como revisado.');
    }

    /**
     * @param  Builder<Conversation>  $query
     */
    private function applyFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'pending' => $query->where('kind', ConversationKind::Staff)
                ->whereHas('messages', fn (Builder $m) => $m->where('sent_as_staff', false)
                    ->whereRaw('messages.id > coalesce(conversations.staff_last_read_message_id, 0)')),
            'team' => $query->where('kind', ConversationKind::Staff),
            'reported' => $query->whereHas('messages.reports', fn (Builder $r) => $r->whereNull('resolved_at')),
            'flagged' => $query->whereHas('messages', fn (Builder $m) => $m->whereNotNull('flags')),
            'unaddressed' => $query->whereIn('kind', [ConversationKind::Post, ConversationKind::Legacy])
                ->whereDoesntHave('participants', fn (Builder $p) => $p->where(fn (Builder $q) => $q
                    ->whereNull('conversations.starter_id')
                    ->orWhereColumn('conversation_participants.user_id', '!=', 'conversations.starter_id'))),
            'legacy' => $query->where('kind', ConversationKind::Legacy),
            default => null,
        };
    }

    private function resolveFilter(Request $request): ?string
    {
        $filter = (string) $request->query('filter');

        return array_key_exists($filter, self::FILTERS) ? $filter : null;
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * Counters shown above the list; they ignore the active filters on purpose
     * so the numbers stay comparable between visits.
     *
     * @return array{threads: int, pending: int, reported: int, flagged: int}
     */
    private function stats(): array
    {
        $pending = Conversation::query();
        $this->applyFilter($pending, 'pending');

        return [
            'threads' => Conversation::query()->whereHas('messages')->count(),
            'pending' => $pending->count(),
            'reported' => MessageReport::query()->whereNull('resolved_at')->count(),
            'flagged' => Message::query()->whereNotNull('flags')->where('created_at', '>=', now()->subDays(7))->count(),
        ];
    }
}
