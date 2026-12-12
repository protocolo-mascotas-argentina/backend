<?php

namespace App\Http\Controllers;

use App\Enums\PetPostAbility;
use App\Http\Requests\StoreReviewListVoteRequest;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Services\ReviewList\ReviewListDelivery;
use App\Services\ReviewList\ReviewListVotes;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Signed-in visitors voting on a pair from a list, and the shortcut that
 * sends the owner of one of the posts to answer as a family instead.
 */
class ReviewListVoteController extends Controller
{
    public function __construct(
        private readonly ReviewListVotes $votes,
        private readonly ReviewListDelivery $delivery,
    ) {}

    public function vote(StoreReviewListVoteRequest $request, ReviewList $reviewList, ReviewListEntry $entry): JsonResponse|RedirectResponse
    {
        $this->loadPair($reviewList, $entry);

        $cast = $this->votes->cast($request->user(), $entry, $request->string('direction')->toString());

        if (! $request->expectsJson()) {
            return back()->with($cast ? 'success' : 'error', $cast ? 'Registramos tu voto.' : 'Esta coincidencia ya no admite votos.');
        }

        return response()->json([
            'level' => $cast ? 'success' : 'error',
            'message' => $cast ? null : 'Esta coincidencia ya no admite votos.',
            'html' => view('review-lists._votes', [
                'entry' => $entry,
                'tally' => $this->votes->tallies([$entry], $request->user())[$entry->id],
                'alwaysShowCounts' => $request->boolean('always_show_counts'),
            ])->render(),
        ], $cast ? 200 : 422);
    }

    public function respond(Request $request, ReviewList $reviewList, ReviewListEntry $entry): RedirectResponse
    {
        $this->loadPair($reviewList, $entry);

        abort_unless($reviewList->isAlive(), 410);

        $post = collect($entry->posts())->first(fn ($post): bool => $request->user()->can(PetPostAbility::Manage, $post));

        abort_if($post === null, 403);

        $recipient = $this->delivery->recipientFor($reviewList, $post);

        return redirect()->to(route('review-lists.recipient.show', [$reviewList, $recipient]).'#par-'.$entry->id);
    }

    private function loadPair(ReviewList $reviewList, ReviewListEntry $entry): void
    {
        abort_unless($entry->review_list_id === $reviewList->id, 404);

        $entry->setRelation('reviewList', $reviewList);
        $entry->load(['pairable' => function (MorphTo $morphTo): void {
            $morphTo->morphWith([
                PetComparison::class => ['lostPet', 'foundPet'],
                PetSightseeing::class => ['lostPet', 'seenPet'],
            ]);
        }]);
    }
}
