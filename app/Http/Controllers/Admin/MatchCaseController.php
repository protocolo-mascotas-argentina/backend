<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMatchCaseDecisionRequest;
use App\Models\ContactUnlock;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Services\MatchCase\MatchCaseActorResolver;
use App\Services\MatchCase\MatchCaseContacts;
use App\Services\MatchCase\MatchCaseFlow;
use App\Services\MatchCase\MatchCaseGate;
use App\Services\MatchCase\MatchCaseNotifier;
use App\Services\MatchCase\MatchCaseOutreach;
use App\Services\MatchCase\MatchCaseRecorder;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use App\Utils\Enums\MatchCaseEventType;
use App\Utils\Enums\MatchCaseState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moderation console for the coincidence process: the queue of open cases, the
 * manual promotion of a comparison, and the actions only the team can take.
 */
class MatchCaseController extends Controller
{
    public function __construct(
        private readonly MatchCaseFlow $flow,
        private readonly MatchCaseGate $gate,
        private readonly MatchCaseNotifier $notifier,
        private readonly MatchCaseRecorder $recorder,
        private readonly MatchCaseActorResolver $resolver,
        private readonly MatchCaseContacts $contacts,
        private readonly MatchCaseOutreach $outreach,
    ) {}

    public function index(Request $request): View
    {
        $state = $request->string('estado')->toString();
        $reference = trim($request->string('ref')->toString());

        $cases = MatchCase::query()
            ->with(['participants', 'lostPet.petable', 'foundPet.petable'])
            ->when(
                $reference !== '',
                fn (Builder $query) => $this->filterByReference($query, $reference),
                fn (Builder $query) => $query->when(
                    in_array($state, array_column(MatchCaseState::cases(), 'value'), true),
                    fn (Builder $stateQuery) => $stateQuery->where('state', $state),
                    fn (Builder $stateQuery) => $stateQuery->whereIn('state', array_column(MatchCaseState::openCases(), 'value')),
                ),
            )
            ->orderByDesc('whitelisted_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.match-cases.index', [
            'cases' => $cases,
            'states' => MatchCaseState::cases(),
            'currentState' => $state,
            'currentReference' => $reference,
            'counts' => MatchCase::query()
                ->selectRaw('state, count(*) as total')
                ->groupBy('state')
                ->pluck('total', 'state'),
        ]);
    }

    /**
     * Search by any of the references the team quotes: the case itself (MMC),
     * the similarity it came from (MMS) or one of the pets (MMN). A bare number
     * is read as a case id, which is what the queue is about.
     *
     * @param  Builder<MatchCase>  $query
     * @return Builder<MatchCase>
     */
    private function filterByReference(Builder $query, string $reference): Builder
    {
        if (PetComparison::isReference($reference)) {
            return $query->where('pet_comparison_id', PetComparison::parseReference($reference));
        }

        if (Pet::isReference($reference)) {
            $petId = Pet::parseReference($reference);

            return $query->where(
                fn (Builder $petQuery) => $petQuery
                    ->whereHas('lostPet', fn (Builder $post) => $post->where('petable_id', $petId))
                    ->orWhereHas('foundPet', fn (Builder $post) => $post->where('petable_id', $petId))
            );
        }

        return $query->whereReference($reference);
    }

    public function show(Request $request, MatchCase $matchCase): View
    {
        $matchCase->load([
            'participants.user',
            'participants.contact',
            'petComparison',
            'lostPet.petable',
            'foundPet.petable',
            'messages.participant',
            'messages.onBehalfOf',
            'messages.author',
            'events.participant',
            'events.actor',
        ]);

        return view('admin.match-cases.show', [
            'matchCase' => $matchCase,
            'actor' => $this->resolver->resolve($matchCase, $request->user()),
            'token' => null,
            'decisions' => MatchCaseDecision::actionable(),
            'discardReasons' => MatchCaseDecisionReason::cases(),
            'contactsVisible' => $this->contacts->areVisible($matchCase),
            'contactUnlocks' => $matchCase->petComparison === null ? collect() : ContactUnlock::query()
                ->whereMorphedTo('pair', $matchCase->petComparison)
                ->with('user')
                ->oldest()
                ->get(),
            'contactCards' => $matchCase->participants
                ->mapWithKeys(fn (MatchCaseParticipant $participant): array => [
                    $participant->id => $this->contacts->cardFor($participant),
                ])->all(),
            'outreachLinks' => $matchCase->participants
                ->mapWithKeys(fn (MatchCaseParticipant $participant): array => [
                    $participant->id => $this->outreach->whatsappLinkFor($matchCase, $participant),
                ])->all(),
        ]);
    }

    /**
     * The team answers for a family that told them by phone, WhatsApp or email.
     * It goes through the same state machine as a family clicking the button,
     * so two recorded confirmations still park the case in `reunion_pending`
     * for a moderator to finalise, and a recorded discard still closes it.
     */
    public function decide(StoreMatchCaseDecisionRequest $request, MatchCase $matchCase, MatchCaseParticipant $participant): RedirectResponse
    {
        abort_unless($participant->match_case_id === $matchCase->id, 404);

        if (! $matchCase->isOpen()) {
            return back()->with('error', 'El caso ya está cerrado: reabrilo antes de registrar una respuesta.');
        }

        $this->flow->recordDecision(
            $matchCase,
            $participant,
            MatchCaseDecision::from($request->string('decision')->toString()),
            $request->filled('reason') ? MatchCaseDecisionReason::from($request->string('reason')->toString()) : null,
            $request->input('note'),
            $request->user(),
        );

        return back()->with('success', 'Registramos la respuesta de '.$participant->displayName().'.');
    }

    /**
     * Manual whitelisting: the gate's thresholds and votes are bypassed, which
     * is how old or borderline comparisons enter the process.
     */
    public function promote(Request $request, PetComparison $petComparison): RedirectResponse
    {
        $matchCase = $this->gate->forcePromote($petComparison, $request->user());

        if (! $matchCase instanceof MatchCase) {
            return back()->with('error', 'No se pudo habilitar: ya existe un caso o alguna publicación no está activa.');
        }

        return redirect()
            ->route('admin.match-cases.show', $matchCase)
            ->with('success', 'Habilitamos la coincidencia y avisamos a las dos partes.');
    }

    public function finalize(Request $request, MatchCase $matchCase): RedirectResponse
    {
        $reunitedPet = $this->flow->finalizeReunion($matchCase, $request->user());

        if ($reunitedPet === null) {
            return back()->with('error', 'El caso no está esperando confirmación de reencuentro.');
        }

        return back()->with('success', 'Reencuentro confirmado y publicaciones cerradas.');
    }

    public function rejectReunion(Request $request, MatchCase $matchCase): RedirectResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        $this->flow->rejectReunion($matchCase, $request->user(), $request->input('note'));

        return back()->with('success', 'El caso volvió a verificación.');
    }

    public function reopen(Request $request, MatchCase $matchCase): RedirectResponse
    {
        $this->flow->reopen($matchCase, $request->user());

        return back()->with('success', 'Reabrimos el caso y limpiamos las respuestas anteriores.');
    }

    public function cancel(Request $request, MatchCase $matchCase): RedirectResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        $this->flow->cancel($matchCase, $request->user(), $request->input('note'));

        return back()->with('success', 'Cancelamos el caso.');
    }

    /**
     * Saving the group link sends it to both families right away.
     */
    public function storeWhatsappGroup(Request $request, MatchCase $matchCase): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_group_url' => ['required', 'url', 'max:255'],
        ]);

        $matchCase->forceFill([
            'whatsapp_group_url' => $validated['whatsapp_group_url'],
            'whatsapp_group_set_by_user_id' => $request->user()->id,
            'whatsapp_group_sent_at' => now(),
        ])->save();

        $matchCase->load('participants');

        $this->notifier->sendWhatsappGroup($matchCase);

        $this->recorder->record($matchCase, MatchCaseEventType::WhatsappLinkSent, $request->user(), null, [
            'detail' => 'enviamos el grupo a las dos partes',
        ]);

        return back()->with('success', 'Guardamos el grupo y se lo enviamos a las dos partes.');
    }

    /**
     * The families keep the case and the thread; only the phone numbers and
     * mails stop being shown. Locking a family out of its own case is a
     * separate, per-participant decision.
     */
    public function toggleContacts(Request $request, MatchCase $matchCase): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($matchCase->contactsAreVisible()) {
            $this->contacts->hide($matchCase, $request->user(), $validated['note'] ?? null);

            return back()->with('success', 'Ocultamos los datos de contacto.');
        }

        $this->contacts->reveal($matchCase, $request->user());

        return back()->with('success', 'Las dos partes vuelven a ver los datos de contacto.');
    }

    public function revokeToken(Request $request, MatchCase $matchCase, MatchCaseParticipant $participant): RedirectResponse
    {
        abort_unless($participant->match_case_id === $matchCase->id, 404);

        $participant->forceFill(['token_revoked_at' => now()])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::TokenRevoked, $request->user(), $participant, [
            'detail' => 'se revocó el enlace de '.$participant->displayName(),
        ]);

        return back()->with('success', 'Enlace revocado.');
    }
}
