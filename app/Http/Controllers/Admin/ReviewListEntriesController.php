<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToReviewListWorkbench;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReviewListEntriesRequest;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Services\ReviewList\ReviewListComposer;
use App\Services\ReviewList\ReviewListPairResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pairs going in and out of a list. "Agregar a lista" buttons all over the
 * site post here, naming an open list or "nueva" to start one on the spot.
 */
class ReviewListEntriesController extends Controller
{
    use RespondsToReviewListWorkbench;

    public function __construct(
        private readonly ReviewListComposer $composer,
        private readonly ReviewListPairResolver $resolver,
    ) {}

    public function store(StoreReviewListEntriesRequest $request): JsonResponse|RedirectResponse
    {
        $reviewList = $request->input('review_list') === 'nueva'
            ? $this->composer->create(['title' => $request->string('title')->toString()], $request->user())
            : ReviewList::query()->alive()->where('ulid', $request->string('review_list')->toString())->firstOrFail();

        $resolved = $this->resolver->resolveMany($request->pairsInput());

        foreach ($resolved['pairs'] as $pair) {
            $this->composer->add($reviewList, $pair, $request->user(), $request->input('note'));
        }

        $added = count($resolved['pairs']);

        return $this->workbenchResponse(
            $request,
            $reviewList,
            $added > 0
                ? trans_choice('{1} Agregamos 1 par a la lista.|[2,*] Agregamos :count pares a la lista.', $added)
                : 'No pudimos agregar ningún par.',
            $added > 0 ? 'success' : 'error',
            ['pair_errors' => $resolved['errors']],
        );
    }

    public function destroy(Request $request, ReviewList $reviewList, ReviewListEntry $entry): JsonResponse|RedirectResponse
    {
        $this->composer->remove($entry);

        return $this->workbenchResponse($request, $reviewList, 'Quitamos el par de la lista.');
    }
}
