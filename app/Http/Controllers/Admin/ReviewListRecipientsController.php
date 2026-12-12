<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToReviewListWorkbench;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewListRecipientRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReviewList;
use App\Models\SeenPet;
use App\Services\ReviewList\ReviewListDelivery;
use App\Services\ReviewList\ReviewListPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sending a list to the families behind its posts, by email or by a link the
 * team copies into a WhatsApp chat.
 */
class ReviewListRecipientsController extends Controller
{
    use RespondsToReviewListWorkbench;

    public function __construct(
        private readonly ReviewListDelivery $delivery,
        private readonly ReviewListPresenter $presenter,
    ) {}

    public function send(ReviewListRecipientRequest $request, ReviewList $reviewList): JsonResponse|RedirectResponse
    {
        abort_unless($reviewList->isAlive(), 410);

        $post = $this->postOnList($request, $reviewList);
        $recipient = $this->delivery->recipientFor($reviewList, $post);

        if (! $this->delivery->send($recipient, $request->user())) {
            return $this->workbenchResponse($request, $reviewList, 'Esa publicación no tiene correo: copiá el enlace y mandalo por WhatsApp.', 'error');
        }

        return $this->workbenchResponse($request, $reviewList, "Enviamos la lista a {$recipient->displayName()}.");
    }

    public function sendAll(Request $request, ReviewList $reviewList): JsonResponse|RedirectResponse
    {
        abort_unless($reviewList->isAlive(), 410);

        $this->presenter->loadEntries($reviewList);

        $sent = 0;
        $skipped = 0;

        foreach ($this->delivery->audience($reviewList) as $member) {
            $recipient = $this->delivery->recipientFor($reviewList, $member['post']);

            $this->delivery->send($recipient, $request->user()) ? $sent++ : $skipped++;
        }

        return $this->workbenchResponse($request, $reviewList, "Enviamos la lista a {$sent} familias".($skipped > 0 ? " ({$skipped} sin correo)." : '.'));
    }

    public function link(ReviewListRecipientRequest $request, ReviewList $reviewList): JsonResponse|RedirectResponse
    {
        abort_unless($reviewList->isAlive(), 410);

        $post = $this->postOnList($request, $reviewList);
        $recipient = $this->delivery->recipientFor($reviewList, $post);

        return $this->workbenchResponse(
            $request,
            $reviewList,
            "Enlace para {$recipient->displayName()} listo para copiar.",
            'success',
            ['copied_link' => $this->delivery->copyableLink($recipient, $request->user())],
        );
    }

    private function postOnList(ReviewListRecipientRequest $request, ReviewList $reviewList): LostPet|FoundPet|SeenPet
    {
        $post = $request->targetPost();

        $this->presenter->loadEntries($reviewList);

        abort_unless($this->delivery->isOnList($reviewList, $post), 422);

        return $post;
    }
}
