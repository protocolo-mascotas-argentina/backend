<?php

namespace App\Services\ReviewList;

use App\Models\ReviewList;
use App\Models\ReviewListResponse;

/**
 * The team's page of one list, as data and as the sections the page swaps
 * in place after every action, so the whole page never reloads.
 */
class ReviewListWorkbench
{
    /**
     * The section name the page uses => the partial that renders it.
     */
    private const SECTIONS = [
        'header' => 'admin.review-lists.partials.header',
        'nav' => 'admin.review-lists.partials.nav',
        'pares' => 'admin.review-lists.partials.entries',
        'agregar' => 'admin.review-lists.partials.add',
        'familias' => 'admin.review-lists.partials.families',
    ];

    public function __construct(
        private readonly ReviewListPresenter $presenter,
        private readonly ReviewListComposer $composer,
        private readonly ReviewListDelivery $delivery,
        private readonly ReviewListVotes $votes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function viewData(ReviewList $reviewList): array
    {
        $reviewList = $reviewList->fresh(['creator', 'focusPet', 'recipients']) ?? $reviewList;

        $cards = $this->presenter->cards($reviewList);

        return [
            'reviewList' => $reviewList,
            'cards' => $cards,
            'tallies' => $this->votes->tallies(array_map(fn (ReviewListEntryCard $card) => $card->entry, $cards), auth()->user()),
            'responses' => ReviewListResponse::query()
                ->whereIn('review_list_entry_id', $reviewList->entries->pluck('id'))
                ->whereNotNull('decision')
                ->with('recipient')
                ->get()
                ->groupBy('review_list_entry_id'),
            'suggestions' => $this->composer->suggestions($reviewList),
            'audience' => $this->delivery->audience($reviewList),
            'maxExpiryDate' => now()->addDays((int) config('biz.review_lists.max_expiry_days', 30))->toDateString(),
        ];
    }

    /**
     * Every section of the page, freshly rendered.
     *
     * @return array<string, string>
     */
    public function sections(ReviewList $reviewList): array
    {
        $data = $this->viewData($reviewList);

        return collect(self::SECTIONS)
            ->map(fn (string $view): string => view($view, $data)->render())
            ->all();
    }
}
