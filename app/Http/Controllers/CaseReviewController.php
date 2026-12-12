<?php

namespace App\Http\Controllers;

use App\Enums\CaseReviewReason;
use App\Http\Requests\CaseReview\CaseReviewPageRequest;
use App\Http\Requests\CaseReview\RecordCaseReviewMarksRequest;
use App\Models\CaseReviewItem;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\CaseReview\CaseReviewAccess;
use App\Services\CaseReview\CaseReviewNotBuildable;
use App\Services\CaseReview\CaseReviewPresenter;
use App\Services\CaseReview\CaseReviewProgress;
use App\Services\CaseReview\CaseReviewRequester;
use App\Services\CaseReview\CaseReviewSpares;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Repaso caso por caso": the family behind a lost post, or a moderator, plays
 * every post the engine scanned for the case, one by one, and can set any of
 * them aside for a deeper look. The page is a shell; slides come in pages
 * from {@see self::slides()} and progress goes back in batches.
 */
class CaseReviewController extends Controller
{
    public function __construct(
        private readonly CaseReviewAccess $access,
        private readonly CaseReviewProgress $progress,
    ) {}

    public function show(Request $request, Pet $pet, CaseReviewPresenter $presenter, CaseReviewRequester $requester): View
    {
        $lostPet = $this->lostPet($request, $pet);
        $user = $request->user();
        $staff = $this->access->isStaff($user);
        $summary = $this->progress->summary($lostPet, $user);

        return view('pets.case-review', [
            'pet' => $pet,
            'lostPet' => $lostPet,
            'latestRun' => $this->progress->latestRun($lostPet),
            'runsCount' => $lostPet->caseReviewRuns()->count(),
            'summary' => $summary,
            'ownerProgress' => $staff && ! $this->access->isOwner($user, $lostPet) ? $this->progress->ownerProgress($lostPet) : null,
            'nextRequestAt' => $requester->nextRequestAt($lostPet, $user),
            'isStaff' => $staff,
            'people' => $this->progress->people($lostPet),
            'movie' => [
                'lost' => $presenter->lostSide($lostPet, $user),
                'endpoints' => [
                    'slides' => route('pet.case-review.slides', $pet),
                    'marks' => route('pet.case-review.marks', $pet),
                    'summary' => route('pet.case-review.summary', $pet),
                    'spare' => route('pet.case-review.spare', [$pet, '__ITEM__']),
                ],
                'pageSize' => CaseReviewPresenter::PAGE_SIZE,
                'staff' => $staff,
                'hud' => [
                    'total' => $summary['total'],
                    'reviewed' => $summary['reviewed'],
                    'pending_decisions' => $summary['pending_decisions'],
                    'spared' => $summary['spared'],
                    'new_since' => $summary['new_since'],
                ],
                'reasons' => array_map(fn (CaseReviewReason $reason): array => ['code' => $reason->value, 'label' => $reason->label()], CaseReviewReason::cases()),
            ],
        ]);
    }

    public function store(Request $request, Pet $pet, CaseReviewRequester $requester): RedirectResponse
    {
        $lostPet = $this->lostPet($request, $pet);

        try {
            $requester->request($lostPet, $request->user());
        } catch (CaseReviewNotBuildable $e) {
            return redirect()->route('pet.case-review.show', $pet)->with('error', $e->getMessage());
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('pidió actualizar el repaso caso por caso');

        return redirect()->route('pet.case-review.show', $pet)
            ->with('success', 'Estamos armando el repaso. Puede tardar unos minutos.');
    }

    public function slides(CaseReviewPageRequest $request, Pet $pet, CaseReviewPresenter $presenter): JsonResponse
    {
        $lostPet = $this->lostPet($request, $pet);

        return response()->json($presenter->page(
            $lostPet,
            $request->user(),
            (string) $request->validated('scope', CaseReviewPresenter::SCOPE_CURRENT),
            (string) $request->validated('filter', CaseReviewPresenter::FILTER_ALL),
            (int) $request->validated('offset', 0),
            (int) $request->validated('limit', CaseReviewPresenter::PAGE_SIZE),
        ));
    }

    public function marks(RecordCaseReviewMarksRequest $request, Pet $pet): JsonResponse
    {
        $lostPet = $this->lostPet($request, $pet);
        $recorded = $this->progress->record($lostPet, $request->user(), $request->validated('marks', []));

        if ($request->filled('seconds')) {
            $this->progress->addWatchTime($lostPet, $request->user(), (int) $request->validated('seconds'));
        }

        $completed = $recorded > 0 ? $this->progress->checkCompletion($lostPet, $request->user()) : null;

        return response()->json(['recorded' => $recorded, 'completed' => $completed !== null]);
    }

    public function summary(Request $request, Pet $pet): JsonResponse
    {
        $lostPet = $this->lostPet($request, $pet);

        return response()->json($this->progress->summary($lostPet, $request->user()));
    }

    public function spare(Request $request, Pet $pet, CaseReviewItem $caseReviewItem, CaseReviewSpares $spares): JsonResponse
    {
        $lostPet = $this->lostPet($request, $pet);
        $this->ensureBelongs($caseReviewItem, $lostPet);

        $spares->spare($caseReviewItem, $lostPet, $request->user());
        $this->progress->checkCompletion($lostPet, $request->user());

        return response()->json(['decision' => 'spared']);
    }

    public function unspare(Request $request, Pet $pet, CaseReviewItem $caseReviewItem, CaseReviewSpares $spares): JsonResponse
    {
        $lostPet = $this->lostPet($request, $pet);
        $this->ensureBelongs($caseReviewItem, $lostPet);

        $spares->unspare($caseReviewItem, $lostPet, $request->user());

        return response()->json(['decision' => 'seen']);
    }

    private function lostPet(Request $request, Pet $pet): LostPet
    {
        $lostPet = $pet->lostPet;

        abort_if($lostPet === null, 404);
        abort_unless($this->access->canView($request->user(), $lostPet), 403);

        return $lostPet;
    }

    private function ensureBelongs(CaseReviewItem $item, LostPet $lostPet): void
    {
        abort_unless((int) $item->run->lost_pet_id === (int) $lostPet->id, 404);
    }
}
