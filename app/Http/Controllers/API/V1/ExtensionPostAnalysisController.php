<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\PetPostKind;
use App\Http\Requests\API\V1\AnalyzeSocialPostRequest;
use App\Models\QuickSearch;
use App\Services\PhotoLookup\PhotoLookupResultCards;
use App\Services\QuickSearch\QuickSearchResultCards;
use App\Services\SocialPosts\AnalyzeSocialPost;
use Illuminate\Http\JsonResponse;

/**
 * "Analizar esta publicación": the extension sends what a Facebook post shows
 * and gets the Buscador's results at once, plus a photo search to poll at
 * /api/v1/photo-lookups/{id}.
 */
class ExtensionPostAnalysisController extends ExtensionApiController
{
    public function store(
        AnalyzeSocialPostRequest $request,
        AnalyzeSocialPost $analyzer,
        QuickSearchResultCards $searchCards,
        PhotoLookupResultCards $lookupCards,
    ): JsonResponse {
        $user = $this->searcher($request);
        $this->ensureVerified($user);

        $analysis = $analyzer->analyze($user, $request->socialPost());

        return response()->json([
            'resolved' => $analysis->resolvedBy === null ? null : ['phrase' => $analysis->resolvedBy],
            'stopped' => $analysis->stoppedAsResolved(),
            'quick_search' => $analysis->quickSearch === null ? null : $this->presentSearch($analysis->quickSearch, $searchCards),
            'quick_search_skipped' => $analysis->quickSearchSkipped,
            'photo_lookup' => $analysis->photoLookup === null ? null : $lookupCards->present($analysis->photoLookup),
            'photo_lookup_skipped' => $analysis->photoLookupSkipped,
            'free_credits' => $this->freeCredits($user),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSearch(QuickSearch $search, QuickSearchResultCards $cards): array
    {
        $parsed = $search->parsedQuery()->completedWith($search->image_attributes ?? []);

        return [
            'id' => $search->getKey(),
            'page_url' => route('quick-search.show', $search),
            'understood' => [
                'searched' => array_map(fn (PetPostKind $kind): string => $kind->label(), $parsed->searchedKinds()),
                'species' => $parsed->species,
                'gender' => $parsed->gender,
                'place' => $search->place_label,
                'event_date' => $parsed->eventDate?->toDateString(),
            ],
            'results' => $cards->for($search)->map(fn (array $card): array => [
                'url' => $card['url'],
                'thumbnail' => $card['thumbnail'],
                'photo' => $card['photo'],
                'kind' => $card['kind'],
                'kind_label' => $card['kindLabel'],
                'zone' => $card['zone'],
                'reference' => $card['reference'],
                'reasons' => $card['reasons'],
            ])->all(),
        ];
    }
}
