<?php

namespace App\Http\Controllers;

use App\Models\ReviewList;
use App\Services\ReviewList\ReviewListEntryCard;
use App\Services\ReviewList\ReviewListPresenter;
use App\Services\ReviewList\ReviewListVotes;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use App\Utils\WhatsApp\WhatsappNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The read-only face of a list, for whoever the team shares it with: photos,
 * references and notes, never a contact detail and never a vote. Signed-in
 * visitors can write to the team about a specific pair.
 */
class ReviewListGuestController extends Controller
{
    public function __construct(
        private readonly ReviewListPresenter $presenter,
        private readonly SEOManager $seoManager,
        private readonly ReviewListVotes $votes,
    ) {}

    public function show(Request $request, ReviewList $reviewList): View|Response
    {
        abort_unless($reviewList->guest_view_enabled, 404);

        if ($reviewList->isExpired()) {
            return response()->view('review-lists.expired', ['reviewList' => $reviewList], 410);
        }

        $whatsapp = new WhatsAppLinkGenerator;
        $supportPhone = WhatsappNumber::from((string) config('biz.whatsapp_support_phone'));
        $cards = $this->presenter->cards($reviewList);

        $reviewList->loadMissing(['focusPet.lostPet', 'focusPet.foundPet', 'focusPet.seenPet']);
        $petName = $reviewList->focusPetName();

        $this->seoManager->apply(
            $petName ? __('review_lists.share_title', ['pet' => $petName]) : __('review_lists.share_title_generic'),
            collect($cards)->first()?->pictureUrl,
            $petName ? __('review_lists.share_description', ['pet' => $petName]) : __('review_lists.share_description_generic'),
        );
        $this->seoManager->noIndex();

        return view('review-lists.guest', [
            'reviewList' => $reviewList,
            'cards' => $cards,
            'tallies' => $this->votes->tallies(collect($cards)->map(fn (ReviewListEntryCard $card) => $card->entry), $request->user()),
            'shareUrl' => 'https://wa.me/?text='.urlencode(__('review_lists.whatsapp_share', [
                'list' => $reviewList->reference(),
                'title' => $reviewList->title,
                'url' => $reviewList->guestUrl(),
            ])),
            'contactUrls' => $request->user() === null || $supportPhone === ''
                ? []
                : collect($cards)->mapWithKeys(fn ($card): array => [
                    $card->entry->id => $whatsapp->generateLink($supportPhone, __('review_lists.whatsapp_contact', [
                        'list' => $reviewList->reference(),
                        'entry' => $card->reference,
                        'url' => $reviewList->guestUrl(),
                    ])),
                ])->all(),
        ]);
    }
}
