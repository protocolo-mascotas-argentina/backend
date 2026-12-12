<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CaseReviewRunStatus;
use App\Enums\CaseReviewSpareStatus;
use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Models\CaseReviewCompletion;
use App\Models\CaseReviewRun;
use App\Models\CaseReviewSpare;
use App\Models\FoundPet;
use App\Models\SeenPet;
use App\Services\CaseReview\CaseReviewNotBuildable;
use App\Services\CaseReview\CaseReviewSpares;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "Reservados por familias": pairs set aside in "Repaso caso por caso". A
 * moderator looks at each and either rescues it (a comparison or sighting
 * listed whatever its score, and a coincidence case for found pairs) or
 * closes it.
 */
class CaseReviewSparesController extends Controller
{
    public function index(Request $request): View
    {
        $status = CaseReviewSpareStatus::tryFrom((string) $request->query('estado')) ?? CaseReviewSpareStatus::Open;

        $spares = CaseReviewSpare::query()
            ->where('status', $status)
            ->with(['lostPet.petable', 'user:id,name', 'item:id,tier,reasons,photo_score,urgent', 'handledBy:id,name'])
            ->orderByDesc('urgent')
            ->orderBy('by_staff')
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.case-review-spares.index', [
            'spares' => $spares,
            'counterparts' => $this->counterparts($spares->getCollection()),
            'familyChecks' => $this->familyChecks($spares->getCollection()),
            'status' => $status,
            'statuses' => CaseReviewSpareStatus::cases(),
            'counts' => CaseReviewSpare::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
        ]);
    }

    /**
     * @param  Collection<int, CaseReviewSpare>  $spares
     * @return Collection<string, FoundPet|SeenPet>
     */
    private function counterparts(Collection $spares): Collection
    {
        $found = FoundPet::query()->whereIn('id', $spares->where('kind', PetPostKind::Found)->pluck('counterpart_id'))->with('petable')->get()->toBase()
            ->mapWithKeys(fn (FoundPet $post): array => ["found:{$post->id}" => $post]);
        $seen = SeenPet::query()->whereIn('id', $spares->where('kind', PetPostKind::Seen)->pluck('counterpart_id'))->with('petable')->get()->toBase()
            ->mapWithKeys(fn (SeenPet $post): array => ["seen:{$post->id}" => $post]);

        return $found->merge($seen);
    }

    /**
     * Whether each case's family went through every case, and whether that
     * still holds after the latest update.
     *
     * @param  Collection<int, CaseReviewSpare>  $spares
     * @return Collection<int, array{completed_at: Carbon, current: bool}>
     */
    private function familyChecks(Collection $spares): Collection
    {
        $lostPetIds = $spares->pluck('lost_pet_id')->unique()->values();

        $latestRuns = CaseReviewRun::query()->whereIn('lost_pet_id', $lostPetIds)->where('status', CaseReviewRunStatus::Ready)
            ->toBase()->selectRaw('lost_pet_id, MAX(id) as id')->groupBy('lost_pet_id')->pluck('id', 'lost_pet_id');

        return CaseReviewCompletion::query()->whereIn('lost_pet_id', $lostPetIds)->where('is_owner', true)->latest('completed_at')->get()
            ->unique('lost_pet_id')
            ->toBase()
            ->mapWithKeys(fn (CaseReviewCompletion $completion): array => [$completion->lost_pet_id => [
                'completed_at' => $completion->completed_at,
                'current' => (int) $completion->case_review_run_id === (int) $latestRuns->get($completion->lost_pet_id),
            ]]);
    }

    public function promote(Request $request, CaseReviewSpare $caseReviewSpare, CaseReviewSpares $spares): RedirectResponse
    {
        abort_unless($caseReviewSpare->isOpen(), 409);

        try {
            $spares->promote($caseReviewSpare, $request->user());
        } catch (CaseReviewNotBuildable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Listo: el par ya figura entre las posibles coincidencias del caso.');
    }

    public function dismiss(Request $request, CaseReviewSpare $caseReviewSpare, CaseReviewSpares $spares): RedirectResponse
    {
        abort_unless($caseReviewSpare->isOpen(), 409);

        $spares->dismiss($caseReviewSpare, $request->user());

        return back()->with('success', 'Reservado cerrado.');
    }
}
