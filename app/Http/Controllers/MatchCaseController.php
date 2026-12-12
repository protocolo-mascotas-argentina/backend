<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMatchCaseAbuseReportRequest;
use App\Http\Requests\StoreMatchCaseDecisionRequest;
use App\Http\Requests\StoreMatchCaseMessageRequest;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Services\Comparison\ComparisonThumbnail;
use App\Services\MatchCase\MatchCaseActor;
use App\Services\MatchCase\MatchCaseActorResolver;
use App\Services\MatchCase\MatchCaseContacts;
use App\Services\MatchCase\MatchCaseFlow;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The process a family walks through once a coincidence is worth checking:
 * discard it, ask to verify, or confirm it is the same pet.
 */
class MatchCaseController extends Controller
{
    public function __construct(
        private readonly MatchCaseActorResolver $resolver,
        private readonly MatchCaseFlow $flow,
        private readonly MatchCaseContacts $contacts,
        private readonly SEOManager $seoManager,
        private readonly ComparisonThumbnail $comparisonThumbnail,
    ) {}

    public function index(Request $request): View
    {
        $this->seoManager->apply('Mis coincidencias');

        $cases = MatchCase::query()
            ->whereHas('participants', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['participants', 'lostPet.petable', 'foundPet.petable'])
            ->orderByRaw("FIELD(state, 'reunion_pending', 'verifying', 'pending') DESC")
            ->orderByDesc('whitelisted_at')
            ->paginate(15);

        return view('match-cases.index', [
            'cases' => $cases,
        ]);
    }

    public function show(Request $request, MatchCase $matchCase, ?string $token = null): View
    {
        $actor = $this->resolver->resolve($matchCase, $request->user(), $token);

        abort_unless($actor->canView(), 403);

        $petComparison = $matchCase->petComparison;

        $this->seoManager->apply(
            'Seguimiento de una coincidencia',
            $petComparison ? $this->comparisonThumbnail->url($petComparison) : null,
            'Dos publicaciones que podrían ser la misma mascota. Mirá las fotos y decinos qué ves.',
        );

        $matchCase->load([
            'participants.user',
            'lostPet.petable',
            'lostPet.location',
            'foundPet.petable',
            'foundPet.location',
            'messages.participant',
            'messages.onBehalfOf',
            'messages.author',
            'events.participant',
        ]);

        $contactsVisible = $this->contacts->areVisible($matchCase);
        $counterpart = $actor->isParticipant()
            ? $matchCase->participantFor($actor->participant->role->counterpart())
            : null;

        if ($contactsVisible && $actor->isParticipant()) {
            $this->contacts->recordView($matchCase, $actor->participant);
        }

        return view('match-cases.show', [
            'matchCase' => $matchCase,
            'petComparison' => $petComparison,
            'actor' => $actor,
            'token' => $actor->viaToken ? $token : null,
            'decisions' => MatchCaseDecision::actionable(),
            'discardReasons' => MatchCaseDecisionReason::cases(),
            'contactsVisible' => $contactsVisible,
            'counterpartCard' => $this->contacts->cardFor($counterpart),
            'ownCard' => $this->contacts->cardFor($actor->participant),
            'contactCards' => $actor->isParticipant()
                ? []
                : $matchCase->participants->mapWithKeys(fn (MatchCaseParticipant $participant): array => [
                    $participant->id => $this->contacts->cardFor($participant),
                ])->all(),
        ]);
    }

    public function decide(StoreMatchCaseDecisionRequest $request, MatchCase $matchCase): RedirectResponse
    {
        $actor = $this->resolver->resolve($matchCase, $request->user(), $request->input('token'));

        abort_unless($actor->canAct(), 403);

        $participant = $this->targetParticipant($matchCase, $actor, $request->filled('participant_id') ? $request->integer('participant_id') : null);

        abort_if($participant === null, 422);

        if (! $matchCase->isOpen()) {
            return $this->backToCase($matchCase, $request->input('token'))
                ->with('error', 'Este caso ya está cerrado.');
        }

        $this->flow->recordDecision(
            $matchCase,
            $participant,
            MatchCaseDecision::from($request->string('decision')->toString()),
            $request->filled('reason') ? MatchCaseDecisionReason::from($request->string('reason')->toString()) : null,
            $request->input('note'),
            $request->user(),
        );

        return $this->backToCase($matchCase, $request->input('token'))
            ->with('success', 'Registramos tu respuesta. ¡Gracias!');
    }

    public function storeMessage(StoreMatchCaseMessageRequest $request, MatchCase $matchCase): RedirectResponse
    {
        $actor = $this->resolver->resolve($matchCase, $request->user(), $request->input('token'));

        abort_unless($actor->canAct(), 403);

        if (! $matchCase->isOpen()) {
            return $this->backToCase($matchCase, $request->input('token'))
                ->with('error', 'Este caso ya está cerrado.');
        }

        $onBehalfOf = null;

        if (! $actor->isParticipant() && $request->filled('on_behalf_of')) {
            $onBehalfOf = $matchCase->participants->firstWhere('id', $request->integer('on_behalf_of'));
        }

        $this->flow->postMessage(
            $matchCase,
            $request->string('body')->toString(),
            $actor->participant,
            $request->user(),
            $onBehalfOf,
        );

        return $this->backToCase($matchCase, $request->input('token'))
            ->with('success', 'Enviamos tu mensaje.');
    }

    /**
     * Something went wrong with the contact exchange and the team has to know.
     */
    public function reportAbuse(StoreMatchCaseAbuseReportRequest $request, MatchCase $matchCase): RedirectResponse
    {
        $actor = $this->resolver->resolve($matchCase, $request->user(), $request->input('token'));

        abort_unless($actor->canAct(), 403);

        $this->contacts->reportAbuse($matchCase, $actor->participant, $request->string('note')->toString());

        return $this->backToCase($matchCase, $request->input('token'))
            ->with('success', 'Recibimos tu reporte. El equipo lo va a revisar.');
    }

    /**
     * A family always acts for itself; a moderator has to say which side they
     * are recording the answer for.
     */
    private function targetParticipant(MatchCase $matchCase, MatchCaseActor $actor, ?int $participantId): ?MatchCaseParticipant
    {
        if ($actor->isParticipant()) {
            return $actor->participant;
        }

        if (! $actor->isModerator || $participantId === null) {
            return null;
        }

        return $matchCase->participants->firstWhere('id', $participantId);
    }

    private function backToCase(MatchCase $matchCase, ?string $token): RedirectResponse
    {
        return redirect()->to(
            $token
                ? route('match-cases.show-token', ['matchCase' => $matchCase->id, 'token' => $token])
                : route('match-cases.show', $matchCase)
        );
    }
}
