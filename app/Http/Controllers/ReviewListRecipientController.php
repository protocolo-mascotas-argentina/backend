<?php

namespace App\Http\Controllers;

use App\Enums\ReviewListDecision;
use App\Http\Requests\StoreReviewListDecisionRequest;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Models\ReviewListRecipient;
use App\Services\ReviewList\ReviewListContacts;
use App\Services\ReviewList\ReviewListDelivery;
use App\Services\ReviewList\ReviewListPresenter;
use App\Services\ReviewList\ReviewListResponder;
use App\Utils\Enums\MatchCaseDecisionReason;
use App\Utils\SEO\SEOManager;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * A family's page of a review list, opened from its personal link.
 *
 * The signed link is the key. Opening it grants the browser session access
 * until the link itself would have lapsed, so the family can answer and open
 * contacts without the signature riding along on every form. Once it lapses
 * the contact details are protected again, and the page offers to mail a new
 * link to the address on file. A logged-in owner of the post needs no link.
 */
class ReviewListRecipientController extends Controller
{
    private const SESSION_KEY = 'review_list_access';

    public function __construct(
        private readonly ReviewListPresenter $presenter,
        private readonly ReviewListContacts $contacts,
        private readonly ReviewListResponder $responder,
        private readonly ReviewListDelivery $delivery,
        private readonly SEOManager $seoManager,
    ) {}

    public function show(Request $request, ReviewList $reviewList, ReviewListRecipient $recipient): View|Response
    {
        $recipient->setRelation('reviewList', $reviewList);

        $this->seoManager->apply($recipient->headline());
        $this->seoManager->noIndex();

        if ($reviewList->isExpired()) {
            return response()->view('review-lists.expired', ['reviewList' => $reviewList], 410);
        }

        if ($request->hasValidSignature()) {
            $this->grant($request, $recipient);
        }

        $hasAccess = $this->hasAccess($request, $recipient);
        $isPreview = ! $hasAccess && $request->user()?->can('manage lists') === true;

        if (! $hasAccess && ! $isPreview) {
            return response()->view('review-lists.link-expired', [
                'reviewList' => $reviewList,
                'recipient' => $recipient,
                'linkDays' => $this->linkDays(),
            ], 403);
        }

        $recipient->load('post');

        if (! $isPreview) {
            $recipient->forceFill(['last_seen_at' => now()])->save();
        }

        $cards = $this->presenter->cardsFor($recipient);

        $contactCards = [];
        $withheld = [];

        foreach ($cards as $card) {
            if ($card->contactsSeen && ! $isPreview && $this->contacts->mayReveal($recipient, $card->entry)) {
                $contactCards[$card->entry->id] = $this->contacts->cardFor($card->entry->otherSideOf($recipient->post));
            }

            $withheld[$card->entry->id] = $this->contacts->withheldReason($recipient, $card->entry);
        }

        return view('review-lists.recipient', [
            'reviewList' => $reviewList,
            'recipient' => $recipient,
            'cards' => $cards,
            'contactCards' => $contactCards,
            'withheld' => $withheld,
            'isPreview' => $isPreview,
            'linkDays' => $this->linkDays(),
            'decisions' => ReviewListDecision::cases(),
            'discardReasons' => array_values(array_filter(
                MatchCaseDecisionReason::cases(),
                fn (MatchCaseDecisionReason $reason): bool => $reason !== MatchCaseDecisionReason::NoResponse,
            )),
        ]);
    }

    public function decide(StoreReviewListDecisionRequest $request, ReviewList $reviewList, ReviewListRecipient $recipient, ReviewListEntry $entry): RedirectResponse
    {
        $this->authorizeAction($request, $reviewList, $recipient, $entry);

        $recorded = $this->responder->record(
            $recipient,
            $entry,
            ReviewListDecision::from($request->string('decision')->toString()),
            $request->filled('reason') ? MatchCaseDecisionReason::from($request->string('reason')->toString()) : null,
            $request->input('note'),
        );

        return $this->backToPage($reviewList, $recipient, $entry)
            ->with($recorded ? 'success' : 'error', $recorded
                ? 'Registramos tu respuesta. ¡Gracias!'
                : 'Esta coincidencia ya no admite respuestas.');
    }

    public function reveal(Request $request, ReviewList $reviewList, ReviewListRecipient $recipient, ReviewListEntry $entry): RedirectResponse
    {
        $this->authorizeAction($request, $reviewList, $recipient, $entry);

        $card = $this->contacts->reveal($recipient, $entry);

        return $this->backToPage($reviewList, $recipient, $entry)
            ->with($card !== null ? 'success' : 'error', $card !== null
                ? 'Acá tenés los datos de contacto. Escribile directamente.'
                : 'Los datos de contacto de esta coincidencia no están disponibles.');
    }

    public function requestLink(ReviewList $reviewList, ReviewListRecipient $recipient): RedirectResponse
    {
        abort_unless($recipient->review_list_id === $reviewList->id, 404);

        $recipient->setRelation('reviewList', $reviewList);

        $this->delivery->resendLink($recipient);

        return redirect()
            ->route('review-lists.recipient.show', [$reviewList, $recipient])
            ->with('success', 'Si la lista sigue vigente, te mandamos un enlace nuevo al correo que tenemos registrado.');
    }

    private function linkDays(): int
    {
        return max(1, intdiv((int) config('biz.review_lists.link_hours', 72), 24));
    }

    private function grant(Request $request, ReviewListRecipient $recipient): void
    {
        $expires = (int) $request->query('expires', (string) now()->addHours((int) config('biz.review_lists.link_hours', 72))->getTimestamp());

        $request->session()->put(self::SESSION_KEY.'.'.$recipient->id, $expires);
    }

    private function hasAccess(Request $request, ReviewListRecipient $recipient): bool
    {
        if ($recipient->user_id !== null && $request->user()?->id === $recipient->user_id) {
            return true;
        }

        $expires = $request->session()->get(self::SESSION_KEY.'.'.$recipient->id);

        return is_int($expires) && $expires > now()->getTimestamp();
    }

    private function authorizeAction(Request $request, ReviewList $reviewList, ReviewListRecipient $recipient, ReviewListEntry $entry): void
    {
        abort_unless($recipient->review_list_id === $reviewList->id && $entry->review_list_id === $reviewList->id, 404);

        if ($reviewList->isExpired()) {
            abort(410);
        }

        abort_unless($this->hasAccess($request, $recipient), 403);

        $recipient->setRelation('reviewList', $reviewList);
        $recipient->load('post');

        $entry->setRelation('reviewList', $reviewList);
        $entry->load(['pairable' => function (MorphTo $morphTo): void {
            $morphTo->morphWith([
                PetComparison::class => ['lostPet.contact', 'lostPet.user', 'foundPet.contact', 'foundPet.user'],
                PetSightseeing::class => ['lostPet.contact', 'lostPet.user', 'seenPet.contact', 'seenPet.user'],
            ]);
        }]);
    }

    private function backToPage(ReviewList $reviewList, ReviewListRecipient $recipient, ReviewListEntry $entry): RedirectResponse
    {
        return redirect()->to(route('review-lists.recipient.show', [$reviewList, $recipient]).'#par-'.$entry->id);
    }
}
